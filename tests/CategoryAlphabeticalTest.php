<?php

namespace App\Tests;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CategoryAlphabeticalTest extends WebTestCase
{
    #[DataProvider('alphabeticalOrders')]
    public function testAlphabeticalRouteReturnsTheFullList(string $order, array $names): void
    {
        $client = self::createClient();
        $repository = $this->createMock(CategoryRepository::class);
        $repository
            ->expects(self::once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with($order)
            ->willReturn([
                $this->category(1, $names[0]),
                $this->category(2, $names[1]),
            ]);

        self::getContainer()->set(CategoryRepository::class, $repository);

        $client->request('GET', '/api/categories/alphabetical/'.$order);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $categories = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($names, array_column($categories, 'name'));
    }

    public static function alphabeticalOrders(): iterable
    {
        yield 'ascending' => ['asc', ['Fantasy', 'Histoire']];
        yield 'descending' => ['desc', ['Histoire', 'Fantasy']];
    }

    private function category(int $id, string $name): Category
    {
        $category = (new Category())->setName($name);
        (new \ReflectionProperty(Category::class, 'id'))->setValue($category, $id);

        return $category;
    }
}
