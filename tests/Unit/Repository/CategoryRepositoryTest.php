<?php

namespace App\Tests\Unit\Repository;

use App\Repository\CategoryRepository;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;

final class CategoryRepositoryTest extends TestCase
{
    public function testInvalidDirectionIsRejectedBeforeQuerying(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects(self::never())->method('getManagerForClass');
        $repository = new CategoryRepository($registry);

        $this->expectException(\InvalidArgumentException::class);

        $repository->findAllCategoryOrderAlphabetical('invalid');
    }
}
