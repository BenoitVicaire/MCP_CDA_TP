<?php

namespace App\Tests\Mcp\Tool;

use App\Entity\Category;
use App\Mcp\Tool\CategoryTool;
use App\Repository\CategoryRepository;
use PHPUnit\Framework\TestCase;

final class CategoryToolTest extends TestCase
{
    public function testListCategoriesReturnsIdAndNameSortedAlphabetically(): void
    {
		// Arrange
		$roman = $this->createStub(Category::class);
		$roman->method('getId')->willReturn(1);
		$roman->method('getName')->willReturn('Roman');

		$essai = $this->createStub(Category::class);
		$essai->method('getId')->willReturn(2);
		$essai->method('getName')->willReturn('Essai');

		$repository = $this->createMock(CategoryRepository::class);
		$repository
			->expects(self::once())
			->method('findAllCategoryOrderAlphabetical')
			->with('ASC')
			->willReturn([$roman, $essai]);
		$tool = (new CategoryTool($repository));

		// Act
		$result = $tool->listCategories();

		// Assert
		self::assertSame(
			[
				['id' => 1, 'name' => 'Roman'],
				['id' => 2, 'name' => 'Essai'],
			],
			$result,
		);
    }

	public function testListCategoriesReturnsEmptyArrayWhenRepositoryIsEmpty(): void
    {
        // Arrange
        $repository = $this->createMock(CategoryRepository::class);
        $repository
            ->expects(self::once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        self::assertSame([], $result);
    }
}
