<?php

namespace App\Tests\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Entity\Category;
use App\Mcp\Tool\BookTool;
use App\Repository\BookRepository;
use Mcp\Exception\ToolCallException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BookToolTest extends TestCase
{
    public function testSearchDelegatesAndProjectsOnlyCatalogueFields(): void
    {
        $book = (new Book())
            ->setTitle('Holly')
            ->setAuthor('Stephen King')
            ->setPublishAt(new \DateTimeImmutable('2023-01-01'))
            ->addCategory((new Category())->setName('Thriller'))
            ->addCategory((new Category())->setName('Polar'));

        $repository = $this->createMock(BookRepository::class);
        $repository->expects(self::once())
            ->method('searchWithCategories')
            ->with(self::equalTo(new BookSearchCriteria(author: 'King', category: 'Polar', yearFrom: 2010, limit: 5)))
            ->willReturn([$book]);

        self::assertSame([[
            'id' => null,
            'title' => 'Holly',
            'author' => 'Stephen King',
            'year' => 2023,
            'categories' => ['Polar', 'Thriller'],
        ]], (new BookTool($repository))->searchBooks(author: 'King', category: 'Polar', yearFrom: 2010, limit: 5));
    }

    public function testEmptyResultsAndDefaultCriteria(): void
    {
        $repository = $this->createMock(BookRepository::class);
        $repository->expects(self::once())
            ->method('searchWithCategories')
            ->with(self::equalTo(new BookSearchCriteria()))
            ->willReturn([]);

        self::assertSame([], (new BookTool($repository))->searchBooks());
    }

    #[DataProvider('invalidArguments')]
    public function testInvalidCriteriaNeverReachTheRepository(array $arguments, string $message): void
    {
        $repository = $this->createMock(BookRepository::class);
        $repository->expects(self::never())->method('searchWithCategories');

        $this->expectException(ToolCallException::class);
        $this->expectExceptionMessage($message);

        (new BookTool($repository))->searchBooks(...$arguments);
    }

    public static function invalidArguments(): iterable
    {
        yield 'limit' => [['limit' => 51], 'limit must be between 1 and 50.'];
        yield 'inverted years' => [['yearFrom' => 2020, 'yearTo' => 2010], 'yearFrom must be less than or equal to yearTo.'];
        yield 'blank title' => [['title' => ' '], 'title must contain between 1 and 100 characters.'];
    }
}
