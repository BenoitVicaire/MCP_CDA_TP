<?php

namespace App\Repository;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use Doctrine\DBAL\Types\Types;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    //    /**
    //     * @return Book[] Returns an array of Book objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('b.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Book
    //    {
    //        return $this->createQueryBuilder('b')
    //            ->andWhere('b.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }


    public function findByTitle(string $title): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.title LIKE :title')
            ->setParameter('title', '%' . $title . '%')
            ->orderBy('b.title')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findPublishedAfter(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.publishAt  <= :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->setMaxResults(10)
            ->getResult()
        ;
    }

    public function findByCategory(string $categoryName): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'categories')
            ->where('categories.name = :category')
            ->setParameter('category', $categoryName)
            ->orderBy('b.id')
            ->getQuery()
            ->getResult();
    }


    public function findByCategories(array $categories): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'cats')
            ->where('cats.name IN (:categories)')
            ->setParameter('categories', $categories)
            ->orderBy('b.id')
            ->getQuery()
            ->getResult();
    }

    public function findBooksByCategoryId(int $id): array
    {
        return $this->createQueryBuilder('b')
            ->innerJoin('b.categories', 'cats')
            ->where('cats.id = :id')
            ->setParameter('id', $id)
            ->orderBy('b.id')
            ->getQuery()
            ->getResult();
    }

    /**
     * All supplied criteria are combined with AND.
     *
     * @return list<Book>
     */
    public function search(BookSearchCriteria $criteria): array
    {
        $qb = $this->createQueryBuilder('b');

        if (null !== $criteria->title) {
            $qb->andWhere("LOWER(b.title) LIKE :title ESCAPE '!'")
                ->setParameter('title', self::containsPattern($criteria->title));
        }

        if (null !== $criteria->author) {
            $qb->andWhere("LOWER(b.author) LIKE :author ESCAPE '!'")
                ->setParameter('author', self::containsPattern($criteria->author));
        }

        if (null !== $criteria->category) {
            // Select books, not collection rows: DISTINCT also handles duplicate category names.
            $qb->distinct()
                ->innerJoin('b.categories', 'searchCategory')
                ->andWhere('LOWER(searchCategory.name) = :category')
                ->setParameter('category', mb_strtolower($criteria->category));
        }

        if (null !== $criteria->yearFrom) {
            $qb->andWhere('b.publishAt >= :yearFrom')
                ->setParameter('yearFrom', new \DateTimeImmutable(sprintf('%04d-01-01', $criteria->yearFrom)), Types::DATETIME_IMMUTABLE);
        }

        if (null !== $criteria->yearTo) {
            // Exclusive start of the following year includes the entirety of yearTo.
            $qb->andWhere('b.publishAt < :yearTo')
                ->setParameter('yearTo', new \DateTimeImmutable(sprintf('%04d-01-01', $criteria->yearTo + 1)), Types::DATETIME_IMMUTABLE);
        }

        return $qb
            ->orderBy('b.publishAt', 'DESC')
            ->addOrderBy('b.title', 'ASC')
            ->addOrderBy('b.id', 'ASC')
            ->setMaxResults($criteria->limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Load all categories of the bounded search results in a single extra query.
     *
     * @return list<Book>
     */
    public function searchWithCategories(BookSearchCriteria $criteria): array
    {
        $books = $this->search($criteria);

        if ([] === $books) {
            return [];
        }

        // No SQL limit on the collection fetch join: the books are already bounded.
        // Doctrine's identity map hydrates the categories on the same managed books.
        $this->createQueryBuilder('b')
            ->addSelect('c')
            ->leftJoin('b.categories', 'c')
            ->where('b.id IN (:ids)')
            ->setParameter('ids', array_map(static fn (Book $book): ?int => $book->getId(), $books))
            ->getQuery()
            ->getResult();

        return $books;
    }

    private static function containsPattern(string $value): string
    {
        // Treat user-supplied LIKE metacharacters as literal characters.
        return '%'.strtr(mb_strtolower($value), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
