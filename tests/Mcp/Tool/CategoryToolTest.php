<?php

namespace App\Tests\Mcp\Tool;

use App\Entity\Category;
use App\Mcp\Tool\CategoryTool;
use App\Repository\CategoryRepository;
use PHPUnit\Framework\TestCase;

final class CategoryToolTest extends TestCase
{
    public function testListsCategoriesUsingRepositoryOrder(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects($this->once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([
                (new Category())->setName('Polar'),
                (new Category())->setName('Science Fiction'),
            ]);

        self::assertSame([
            ['id' => null, 'name' => 'Polar'],
            ['id' => null, 'name' => 'Science Fiction'],
        ], (new CategoryTool($repository))->listCategories());
    }

    public function testEmptyCatalogueReturnsEmptyList(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects($this->once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([]);

        self::assertSame([], (new CategoryTool($repository))->listCategories());
    }
}
