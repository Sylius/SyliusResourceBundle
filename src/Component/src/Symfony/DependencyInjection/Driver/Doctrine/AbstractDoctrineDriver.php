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

namespace Sylius\Resource\Symfony\DependencyInjection\Driver\Doctrine;

use Doctrine\Common\Persistence\ObjectManager as DeprecatedObjectManager;
use Doctrine\Persistence\ObjectManager;
use Sylius\Resource\Metadata\MetadataInterface;
use Sylius\Resource\Symfony\DependencyInjection\Driver\AbstractDriver;
use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

abstract class AbstractDoctrineDriver extends AbstractDriver
{
    protected function getClassMetadataDefinition(MetadataInterface $metadata): Definition
    {
        $definition = new Definition($this->getClassMetadataClassname());
        $definition
            ->setFactory([new Reference($this->getManagerServiceId($metadata)), 'getClassMetadata'])
            ->setArguments([$metadata->getClass('model')])
            ->setPublic(false)
        ;

        return $definition;
    }

    protected function addManager(ContainerBuilder $container, MetadataInterface $metadata): void
    {
        $container->setAlias(
            $metadata->getServiceId('manager'),
            new Alias($this->getManagerServiceId($metadata), true),
        );

        foreach ([DeprecatedObjectManager::class, ObjectManager::class] as $objectManagerClass) {
            if (!class_exists($objectManagerClass)) {
                continue;
            }

            $container->registerAliasForArgument(
                $metadata->getServiceId('manager'),
                $objectManagerClass,
                $metadata->getHumanizedName() . ' manager',
            );
        }
    }

    /**
     * Return the configured object managre name, or NULL if the default
     * manager should be used.
     */
    protected function getObjectManagerName(MetadataInterface $metadata): ?string
    {
        if (!$metadata->hasParameter('options')) {
            return null;
        }

        /** @var string[] $options */
        $options = $metadata->getParameter('options');

        return $options['object_manager'] ?? null;
    }

    abstract protected function getManagerServiceId(MetadataInterface $metadata): string;

    abstract protected function getClassMetadataClassname(): string;
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Doctrine\AbstractDoctrineDriver::class, false)) {
    class_alias(AbstractDoctrineDriver::class, \Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Doctrine\AbstractDoctrineDriver::class);
}
