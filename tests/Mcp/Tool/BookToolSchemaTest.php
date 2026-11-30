<?php

namespace App\Tests\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Mcp\Tool\BookTool;
use Mcp\Capability\Discovery\DocBlockParser;
use Mcp\Capability\Discovery\SchemaGenerator;
use PHPUnit\Framework\TestCase;

final class BookToolSchemaTest extends TestCase
{
    public function testGeneratedInputSchemaPreservesOptionalNullableCriteriaAndConstraints(): void
    {
        $schema = (new SchemaGenerator(new DocBlockParser()))
            ->generate(new \ReflectionMethod(BookTool::class, 'searchBooks'));

        self::assertSame('object', $schema['type']);
        self::assertSame([], $schema['required'] ?? []);
        $properties = $schema['properties'];
        self::assertSame(['title', 'author', 'category', 'yearFrom', 'yearTo', 'limit'], array_keys($properties));

        foreach (['title' => 100, 'author' => 50, 'category' => 50] as $name => $maxLength) {
            self::assertArrayNotHasKey('type', $properties[$name]);
            self::assertSame([
                ['type' => 'string', 'minLength' => 1, 'maxLength' => $maxLength],
                ['type' => 'null'],
            ], $properties[$name]['anyOf']);
            self::assertNotEmpty($properties[$name]['description']);
        }

        foreach (['yearFrom', 'yearTo'] as $name) {
            self::assertArrayNotHasKey('type', $properties[$name]);
            self::assertSame([
                [
                    'type' => 'integer',
                    'minimum' => BookSearchCriteria::MIN_YEAR,
                    'maximum' => BookSearchCriteria::MAX_YEAR,
                ],
                ['type' => 'null'],
            ], $properties[$name]['anyOf']);
            self::assertNotEmpty($properties[$name]['description']);
        }

        self::assertSame('integer', $properties['limit']['type']);
        self::assertSame(1, $properties['limit']['minimum']);
        self::assertSame(BookSearchCriteria::MAX_LIMIT, $properties['limit']['maximum']);
        self::assertSame(10, $properties['limit']['default']);
    }
}
