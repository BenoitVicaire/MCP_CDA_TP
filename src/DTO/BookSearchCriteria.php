<?php

namespace App\DTO;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Immutable criteria for a catalogue search, independent of HTTP and MCP.
 */
#[Exclude]
final readonly class BookSearchCriteria
{
    public const int MAX_LIMIT = 50;
    public const int MIN_YEAR = 1000;
    public const int MAX_YEAR = 9998;

    public ?string $title;
    public ?string $author;
    public ?string $category;

    public function __construct(
        ?string $title = null,
        ?string $author = null,
        ?string $category = null,
        public ?int $yearFrom = null,
        public ?int $yearTo = null,
        public int $limit = 10,
    ) {
        $this->title = self::normalizeText($title, 100, 'title');
        $this->author = self::normalizeText($author, 50, 'author');
        $this->category = self::normalizeText($category, 50, 'category');

        foreach (['yearFrom' => $yearFrom, 'yearTo' => $yearTo] as $field => $year) {
            if (null !== $year && ($year < self::MIN_YEAR || $year > self::MAX_YEAR)) {
                throw new \InvalidArgumentException(sprintf('%s must be between %d and %d.', $field, self::MIN_YEAR, self::MAX_YEAR));
            }
        }

        if (null !== $yearFrom && null !== $yearTo && $yearFrom > $yearTo) {
            throw new \InvalidArgumentException('yearFrom must be less than or equal to yearTo.');
        }

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new \InvalidArgumentException(sprintf('limit must be between 1 and %d.', self::MAX_LIMIT));
        }
    }

    private static function normalizeText(?string $value, int $maxLength, string $field): ?string
    {
        if (null === $value) {
            return null;
        }

        $value = trim($value);

        if ('' === $value || mb_strlen($value) > $maxLength) {
            throw new \InvalidArgumentException(sprintf('%s must contain between 1 and %d characters.', $field, $maxLength));
        }

        return $value;
    }
}
