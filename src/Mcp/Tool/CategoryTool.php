<?php

namespace App\Mcp\Tool;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Mcp\Capability\Attribute\McpTool;

final class CategoryTool
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    /**
     * Liste les catégories disponibles dans le catalogue de livres, par ordre alphabétique.
     *
     * @return list<array{id: int|null, name: string|null}>
     */
    #[McpTool(name: 'list_categories')]
    public function listCategories(): array
    {
        return array_map(
            static fn (Category $category): array => [
                'id' => $category->getId(),
                'name' => $category->getName(),
            ],
            $this->categoryRepository->findAllCategoryOrderAlphabetical('ASC'),
        );
    }
}
