<?php

namespace App\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Repository\BookRepository;
use Mcp\Capability\Attribute\McpTool;

final class BookTool
{
    public function __construct(
        private readonly BookRepository $bookRepository,
    ) {
    }

    /**
     * Recherche les livres du catalogue. Tous les critères sont facultatifs et cumulés avec AND.
     * Les résultats sont triés du plus récent au plus ancien. Omettre les critères inutilisés.
     *
     * @param string|null $title Titre ou partie du titre
     * @param string|null $author Auteur ou partie du nom
     * @param string|null $category Nom exact d'une catégorie (voir list_categories)
     * @param int|null $yearFrom Année minimale inclusive (1000 à 9998)
     * @param int|null $yearTo Année maximale inclusive (1000 à 9998)
     * @param int $limit Nombre maximal de livres (1 à 50, défaut 10)
     *
     * @return list<array{id: int|null, title: string|null, author: string|null, year: int|null, categories: list<string>}>
     */
    #[McpTool(name: 'search_books')]
    public function searchBooks(
        ?string $title = null,
        ?string $author = null,
        ?string $category = null,
        ?int $yearFrom = null,
        ?int $yearTo = null,
        int $limit = 10,
    ): array {
        // Invalid criteria throw InvalidArgumentException before any query.
        $criteria = new BookSearchCriteria($title, $author, $category, $yearFrom, $yearTo, $limit);

        return array_map(static function (Book $book): array {
            $categories = [];
            foreach ($book->getCategories() as $category) {
                if (null !== $category->getName()) {
                    $categories[] = $category->getName();
                }
            }
            $categories = array_values(array_unique($categories));
            sort($categories, SORT_STRING);

            return [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'year' => null === $book->getPublishAt() ? null : (int) $book->getPublishAt()->format('Y'),
                'categories' => $categories,
            ];
        }, $this->bookRepository->searchWithCategories($criteria));
    }
}
