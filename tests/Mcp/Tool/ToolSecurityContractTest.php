<?php

namespace App\Tests\Mcp\Tool;

use App\Mcp\Tool\BookTool;
use App\Mcp\Tool\CategoryTool;
use App\Repository\BookRepository;
use Mcp\Schema\JsonRpc\Response;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Schema\Content\TextContent;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Discovery\DocBlockParser;
use Mcp\Capability\Discovery\SchemaGenerator;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Capability\RegistryInterface;
use Mcp\Schema\JsonRpc\Error;
use Mcp\Schema\Request\CallToolRequest;
use Mcp\Schema\Tool;
use Mcp\Server\Handler\Request\CallToolHandler;
use Mcp\Server\Session\SessionInterface;
use Mcp\Capability\Discovery\SchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ToolSecurityContractTest extends TestCase
{
    #[DataProvider('tools')]
    public function testReadOnlyAnnotationsAndClosedInputSchema(string $class, string $method, string $name): void
    {
        $reflection = new \ReflectionMethod($class, $method);
        $attribute = $reflection->getAttributes(McpTool::class)[0]->newInstance();
        self::assertSame($name, $attribute->name);
        self::assertSame([
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ], $attribute->annotations->jsonSerialize());
        $schema = (new SchemaGenerator(new DocBlockParser()))->generate($reflection);
        self::assertFalse($schema['additionalProperties']);
        self::assertSame([], (new SchemaValidator())->validateAgainstJsonSchema(new \stdClass(), $schema));
    }

    public static function tools(): iterable
    {
        yield 'books' => [BookTool::class, 'searchBooks', 'search_books'];
        yield 'categories' => [CategoryTool::class, 'listCategories', 'list_categories'];
    }

    #[DataProvider('invalidCalls')]
    public function testInvalidCallIsRejectedBeforeDispatch(string $class, string $method, string $name, array $arguments): void
    {
        $schema = (new SchemaGenerator(new DocBlockParser()))->generate(new \ReflectionMethod($class, $method));
        $reference = new ToolReference(Tool::fromArray(['name' => $name, 'inputSchema' => $schema]), static fn () => []);
        $registry = $this->createMock(RegistryInterface::class);
        $registry->expects(self::once())->method('getTool')->with($name)->willReturn($reference);
        $dispatcher = $this->createMock(ReferenceHandlerInterface::class);
        $dispatcher->expects(self::never())->method('handle');
        $handler = new CallToolHandler($registry, $dispatcher);
        $request = (new CallToolRequest($name, $arguments))->withId(1);
        $result = $handler->handle($request, $this->createStub(SessionInterface::class));

        self::assertInstanceOf(Error::class, $result);
        self::assertSame(Error::INVALID_PARAMS, $result->code);
        self::assertSame(1, $result->id);
    }

    public static function invalidCalls(): iterable
    {
        foreach ([
            'unknown field' => ['unknown' => true],
            'reserved field' => ['_session' => 'fake'],
            'wrong type' => ['limit' => '10'],
            'null limit' => ['limit' => null],
            'zero limit' => ['limit' => 0],
            'excessive limit' => ['limit' => 51],
            'long title' => ['title' => str_repeat('a', 101)],
            'array author' => ['author' => ['King']],
            'year out of range' => ['yearFrom' => 9999],
        ] as $label => $arguments) {
            yield $label => [BookTool::class, 'searchBooks', 'search_books', $arguments];
        }
        yield 'category unexpected argument' => [CategoryTool::class, 'listCategories', 'list_categories', ['limit' => 1]];
    }

    public function testBusinessErrorIsExposedAsToolError(): void
    {
        $repository = $this->createMock(BookRepository::class);
        $repository->expects(self::never())->method('searchWithCategories');

        $result = $this->dispatchBookTool(new BookTool($repository), ['yearFrom' => 2020, 'yearTo' => 2010]);

        self::assertInstanceOf(Response::class, $result);
        self::assertSame(1, $result->id);
        self::assertInstanceOf(CallToolResult::class, $result->result);
        self::assertTrue($result->result->isError);
        self::assertCount(1, $result->result->content);
        self::assertInstanceOf(TextContent::class, $result->result->content[0]);
        self::assertSame('yearFrom must be less than or equal to yearTo.', $result->result->content[0]->text);
    }

    #[DataProvider('technicalFailures')]
    public function testTechnicalErrorRemainsGeneric(\Throwable $exception): void
    {
        $repository = $this->createMock(BookRepository::class);
        $repository->expects(self::once())->method('searchWithCategories')->willThrowException($exception);

        $result = $this->dispatchBookTool(new BookTool($repository), ['limit' => 3]);

        self::assertInstanceOf(Error::class, $result);
        self::assertSame(1, $result->id);
        self::assertSame(Error::INTERNAL_ERROR, $result->code);
        self::assertSame('Error while executing tool', $result->message);
    }

    public static function technicalFailures(): iterable
    {
        yield 'runtime failure' => [new \RuntimeException('private database details')];
        yield 'repository invalid argument' => [new \InvalidArgumentException('private repository details')];
    }

    private function dispatchBookTool(BookTool $tool, array $arguments): Response|Error
    {
        $schema = (new SchemaGenerator(new DocBlockParser()))->generate(new \ReflectionMethod(BookTool::class, 'searchBooks'));
        $reference = new ToolReference(Tool::fromArray(['name' => 'search_books', 'inputSchema' => $schema]), [$tool, 'searchBooks']);
        $registry = $this->createMock(RegistryInterface::class);
        $registry->expects(self::once())->method('getTool')->with('search_books')->willReturn($reference);
        $dispatcher = $this->createMock(ReferenceHandlerInterface::class);
        $dispatcher->expects(self::once())->method('handle')->willReturnCallback(
            static function ($reference, array $parameters) use ($tool): array {
                unset($parameters['_session'], $parameters['_request']);

                return $tool->searchBooks(...$parameters);
            },
        );

        return (new CallToolHandler($registry, $dispatcher))->handle(
            (new CallToolRequest('search_books', $arguments))->withId(1),
            $this->createStub(SessionInterface::class),
        );
    }

    public function testExplicitNullAndValidBoundaryValuesAreAccepted(): void
    {
        $schema = (new SchemaGenerator(new DocBlockParser()))->generate(new \ReflectionMethod(BookTool::class, 'searchBooks'));
        self::assertSame([], (new SchemaValidator())->validateAgainstJsonSchema([
            'title' => null, 'author' => 'King', 'category' => null,
            'yearFrom' => 1000, 'yearTo' => 9998, 'limit' => 50,
        ], $schema));
    }
}
