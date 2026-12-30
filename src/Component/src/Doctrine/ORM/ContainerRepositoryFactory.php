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

namespace Sylius\Resource\Doctrine\ORM;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository as DoctrineEntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Repository\RepositoryFactory;

final class ContainerRepositoryFactory implements RepositoryFactory
{
    private RepositoryFactory $doctrineFactory;

    /** @var string[] */
    private array $genericEntities;

    /** @var DoctrineEntityRepository[] */
    private array $managedRepositories = [];

    /**
     * @param string[] $genericEntities
     */
    public function __construct(RepositoryFactory $doctrineFactory, array $genericEntities)
    {
        $this->doctrineFactory = $doctrineFactory;
        $this->genericEntities = $genericEntities;
    }

    /**
     * @psalm-suppress InvalidReturnStatement
     * @psalm-suppress InvalidReturnType
     */
    public function getRepository(EntityManagerInterface $entityManager, $entityName): DoctrineEntityRepository
    {
        $metadata = $entityManager->getClassMetadata($entityName);

        if ($metadata->customRepositoryClassName === null && in_array($entityName, $this->genericEntities, true)) {
            /** @psalm-suppress InvalidReturnStatement */
            return $this->getOrCreateRepository($entityManager, $metadata);
        }

        /** @var DoctrineEntityRepository $repository */
        $repository = $this->doctrineFactory->getRepository($entityManager, $entityName);

        return $repository;
    }

    private function getOrCreateRepository(
        EntityManagerInterface $entityManager,
        ClassMetadata $metadata,
    ): DoctrineEntityRepository {
        $repositoryHash = $metadata->getName() . spl_object_hash($entityManager);

        if (!isset($this->managedRepositories[$repositoryHash])) {
            $this->managedRepositories[$repositoryHash] = new EntityRepository($entityManager, $metadata);
        }

        return $this->managedRepositories[$repositoryHash];
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Doctrine\ORM\ContainerRepositoryFactory::class, false)) {
    class_alias(ContainerRepositoryFactory::class, \Sylius\Bundle\ResourceBundle\Doctrine\ORM\ContainerRepositoryFactory::class);
}
