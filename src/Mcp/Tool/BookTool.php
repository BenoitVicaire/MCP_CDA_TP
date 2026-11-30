<?php

namespace App\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Repository\BookRepository;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Schema\ToolAnnotations;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;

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
    #[McpTool(
        name: 'search_books',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function searchBooks(
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                ['type' => 'null'],
            ],
            'description' => 'Titre ou partie du titre',
        ])]
        ?string $title = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => 'Auteur ou partie du nom',
        ])]
        ?string $author = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => 'Nom exact d\'une catégorie (voir list_categories)',
        ])]
        ?string $category = null,
        #[Schema(definition: [
            'anyOf' => [
                [
                    'type' => 'integer',
                    'minimum' => BookSearchCriteria::MIN_YEAR,
                    'maximum' => BookSearchCriteria::MAX_YEAR,
                ],
                ['type' => 'null'],
            ],
            'description' => 'Année minimale inclusive',
        ])]
        ?int $yearFrom = null,
        #[Schema(definition: [
            'anyOf' => [
                [
                    'type' => 'integer',
                    'minimum' => BookSearchCriteria::MIN_YEAR,
                    'maximum' => BookSearchCriteria::MAX_YEAR,
                ],
                ['type' => 'null'],
            ],
            'description' => 'Année maximale inclusive',
        ])]
        ?int $yearTo = null,
        #[Schema(
            type: 'integer',
            minimum: 1,
            maximum: BookSearchCriteria::MAX_LIMIT,
            description: 'Nombre maximal de livres retournés (défaut 10)',
        )]
        int $limit = 10,
    ): array {
        // Only expected criteria errors are safe to expose to the MCP client.
        try {
            $criteria = new BookSearchCriteria($title, $author, $category, $yearFrom, $yearTo, $limit);
        } catch (\InvalidArgumentException $exception) {
            throw new ToolCallException($exception->getMessage(), previous: $exception);
        }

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
