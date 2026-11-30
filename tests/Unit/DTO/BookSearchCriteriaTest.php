<?php

namespace App\Tests\Unit\DTO;

use App\DTO\BookSearchCriteria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BookSearchCriteriaTest extends TestCase
{
    public function testDefaultsAndNormalization(): void
    {
        $criteria = new BookSearchCriteria(author: '  Stephen King  ');

        self::assertSame('Stephen King', $criteria->author);
        self::assertNull($criteria->title);
        self::assertNull($criteria->category);
        self::assertNull($criteria->yearFrom);
        self::assertNull($criteria->yearTo);
        self::assertSame(10, $criteria->limit);
    }

    public function testInclusiveSingleYearAndMaximumLimitAreAllowed(): void
    {
        $criteria = new BookSearchCriteria(yearFrom: 2011, yearTo: 2011, limit: 50);

        self::assertSame(2011, $criteria->yearFrom);
        self::assertSame(2011, $criteria->yearTo);
        self::assertSame(50, $criteria->limit);
    }

    #[DataProvider('invalidCriteria')]
    public function testRejectsInvalidCriteria(array $arguments): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BookSearchCriteria(...$arguments);
    }

    public static function invalidCriteria(): iterable
    {
        yield 'blank title' => [['title' => '   ']];
        yield 'title too long' => [['title' => str_repeat('a', 101)]];
        yield 'author too long' => [['author' => str_repeat('a', 51)]];
        yield 'blank category' => [['category' => '']];
        yield 'category too long' => [['category' => str_repeat('a', 51)]];
        yield 'year before supported range' => [['yearFrom' => 999]];
        yield 'year after supported range' => [['yearTo' => 9999]];
        yield 'inverted years' => [['yearFrom' => 2020, 'yearTo' => 2010]];
        yield 'zero limit' => [['limit' => 0]];
        yield 'negative limit' => [['limit' => -1]];
        yield 'excessive limit' => [['limit' => 51]];
    }
}
