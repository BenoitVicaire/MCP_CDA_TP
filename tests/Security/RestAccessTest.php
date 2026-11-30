<?php

namespace App\Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RestAccessTest extends WebTestCase
{
    #[DataProvider('protectedRoutes')]
    public function testAnonymousRequestsAreRejected(string $method, string $path): void
    {
        self::createClient()->request($method, $path, server: [
            'CONTENT_TYPE' => 'PATCH' === $method ? 'application/merge-patch+json' : 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: in_array($method, ['POST', 'PUT', 'PATCH'], true) ? '{}' : null);

        self::assertResponseStatusCodeSame(401);
    }

    public static function protectedRoutes(): iterable
    {
        yield 'user collection' => ['GET', '/api/users'];
        yield 'user item' => ['GET', '/api/users/1'];
        yield 'replace user' => ['PUT', '/api/users/1'];
        yield 'patch user' => ['PATCH', '/api/users/1'];
        yield 'delete user' => ['DELETE', '/api/users/1'];
        yield 'create category' => ['POST', '/api/category'];
    }

    public function testInvalidSortDirectionDoesNotMatchRoute(): void
    {
        self::createClient()->request('GET', '/api/categories/alphabetical/invalid');

        self::assertResponseStatusCodeSame(404);
    }
}
