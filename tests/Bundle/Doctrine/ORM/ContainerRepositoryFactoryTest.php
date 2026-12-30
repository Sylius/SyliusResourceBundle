<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Bundle\ResourceBundle\Tests\Doctrine\ORM;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository as DoctrineEntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Repository\RepositoryFactory;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\ContainerRepositoryFactory;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

final class ContainerRepositoryFactoryTest extends TestCase
{
    private const ENTITY = \stdClass::class;

    public function testItReturnsTheSameRepositoryForTheSameEntityManager(): void
    {
        $doctrineFactory = $this->createMock(RepositoryFactory::class);
        $doctrineFactory->expects($this->never())->method('getRepository');
        $factory = new ContainerRepositoryFactory($doctrineFactory, [self::ENTITY]);
        $entityManager = $this->createEntityManager(new ClassMetadata(self::ENTITY));

        $repository = $factory->getRepository($entityManager, self::ENTITY);

        $this->assertInstanceOf(EntityRepository::class, $repository);
        $this->assertSame($repository, $factory->getRepository($entityManager, self::ENTITY));
    }

    public function testItReturnsDifferentRepositoriesForDifferentEntityManagers(): void
    {
        $factory = new ContainerRepositoryFactory($this->createMock(RepositoryFactory::class), [self::ENTITY]);

        $this->assertNotSame(
            $factory->getRepository($this->createEntityManager(new ClassMetadata(self::ENTITY)), self::ENTITY),
            $factory->getRepository($this->createEntityManager(new ClassMetadata(self::ENTITY)), self::ENTITY),
        );
    }

    public function testItDelegatesEntitiesWithACustomRepositoryClassToTheDoctrineFactory(): void
    {
        $metadata = new ClassMetadata(self::ENTITY);
        $metadata->customRepositoryClassName = DoctrineEntityRepository::class;

        $this->assertDelegation([self::ENTITY], $metadata);
    }

    public function testItDelegatesNonGenericEntitiesToTheDoctrineFactory(): void
    {
        $this->assertDelegation([], new ClassMetadata(self::ENTITY));
    }

    /** @param string[] $genericEntities */
    private function assertDelegation(array $genericEntities, ClassMetadata $metadata): void
    {
        $entityManager = $this->createEntityManager($metadata);
        $repository = $this->createMock(DoctrineEntityRepository::class);

        $doctrineFactory = $this->createMock(RepositoryFactory::class);
        $doctrineFactory->expects($this->once())
            ->method('getRepository')
            ->with($entityManager, self::ENTITY)
            ->willReturn($repository)
        ;

        $factory = new ContainerRepositoryFactory($doctrineFactory, $genericEntities);

        $this->assertSame($repository, $factory->getRepository($entityManager, self::ENTITY));
    }

    private function createEntityManager(ClassMetadata $metadata): EntityManagerInterface
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturn($metadata);

        return $entityManager;
    }
}
