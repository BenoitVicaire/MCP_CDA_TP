<?php

namespace App\Tests\Integration\Repository;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Factory\BookFactory;
use App\Factory\CategoryFactory;
use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class BookRepositorySearchTest extends KernelTestCase
{
    private BookRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->repository = self::getContainer()->get(BookRepository::class);

        $polar = CategoryFactory::createOne(['name' => 'Polar']);
        $duplicatePolar = CategoryFactory::createOne(['name' => 'Polar']);
        $thriller = CategoryFactory::createOne(['name' => 'Thriller']);

        BookFactory::createOne([
            'title' => 'Holly',
            'author' => 'Stephen King',
            'publishAt' => new \DateTimeImmutable('2023-01-01'),
            'categories' => [$polar, $duplicatePolar, $thriller],
        ]);
        BookFactory::createOne([
            'title' => 'Mr Mercedes',
            'author' => 'Stephen King',
            'publishAt' => new \DateTimeImmutable('2014-12-31 23:59:59'),
            'categories' => [$polar, $thriller],
        ]);
        BookFactory::createOne([
            'title' => '22/11/63',
            'author' => 'Stephen King',
            'publishAt' => new \DateTimeImmutable('2011-01-01'),
            'categories' => [$thriller],
        ]);
        BookFactory::createOne([
            'title' => 'Dune',
            'author' => 'Frank Herbert',
            'publishAt' => new \DateTimeImmutable('1965-01-01'),
        ]);
        BookFactory::createOne([
            'title' => '100%_!',
            'author' => 'Auteur de test',
            'publishAt' => new \DateTimeImmutable('2000-01-01'),
        ]);
        BookFactory::createOne([
            'title' => '100abc',
            'author' => 'Auteur de test',
            'publishAt' => new \DateTimeImmutable('2000-01-01'),
        ]);
    }

    public function testSearchByPartialAuthor(): void
    {
        self::assertSame(['Holly', 'Mr Mercedes', '22/11/63'], $this->titles(new BookSearchCriteria(author: 'king')));
    }

    public function testSearchByPartialTitle(): void
    {
        self::assertSame(['Mr Mercedes'], $this->titles(new BookSearchCriteria(title: 'mercedes')));
    }

    public function testCombinesAllCriteriaAndIncludesEndOfYear(): void
    {
        self::assertSame(['Mr Mercedes'], $this->titles(new BookSearchCriteria(
            title: 'mercedes',
            author: 'king',
            category: 'polar',
            yearFrom: 2011,
            yearTo: 2014,
        )));
        self::assertSame(['Mr Mercedes', '22/11/63'], $this->titles(new BookSearchCriteria(author: 'king', yearFrom: 2011, yearTo: 2014)));
    }

    public function testCategoryMatchesExactlyAndDoesNotDuplicateBooks(): void
    {
        self::assertSame(['Holly', 'Mr Mercedes'], $this->titles(new BookSearchCriteria(category: 'Polar')));
        self::assertSame([], $this->titles(new BookSearchCriteria(category: 'Pol')));
        self::assertSame(['Holly'], $this->titles(new BookSearchCriteria(category: 'Polar', limit: 1)));
    }

    public function testLimitAndOrdering(): void
    {
        self::assertSame(['Holly', 'Mr Mercedes'], $this->titles(new BookSearchCriteria(limit: 2)));
        self::assertSame(['100%_!', '100abc'], $this->titles(new BookSearchCriteria(author: 'Auteur de test')));
    }

    public function testEmptyResultsAndLiteralLikeMetacharacters(): void
    {
        self::assertSame([], $this->titles(new BookSearchCriteria(author: 'Auteur inexistant')));
        self::assertSame(['100%_!'], $this->titles(new BookSearchCriteria(title: '%_!')));
        self::assertSame([], $this->titles(new BookSearchCriteria(title: "' OR 1=1 --")));
    }

    public function testBoundedSearchLoadsAllCategoriesNotOnlyTheMatchingOne(): void
    {
        self::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class)->clear();

        $books = $this->repository->searchWithCategories(new BookSearchCriteria(category: 'Polar', limit: 1));

        self::assertCount(1, $books);
        self::assertSame('Holly', $books[0]->getTitle());
        $categories = $books[0]->getCategories();
        self::assertInstanceOf(\Doctrine\ORM\PersistentCollection::class, $categories);
        self::assertTrue($categories->isInitialized());
        $names = array_map(static fn ($category): ?string => $category->getName(), $categories->toArray());
        sort($names);
        self::assertSame(['Polar', 'Polar', 'Thriller'], $names);
        self::assertSame([], $this->repository->searchWithCategories(new BookSearchCriteria(author: 'Unknown')));
    }

    /** @return list<string|null> */
    private function titles(BookSearchCriteria $criteria): array
    {
        return array_map(static fn (Book $book): ?string => $book->getTitle(), $this->repository->search($criteria));
    }
}
