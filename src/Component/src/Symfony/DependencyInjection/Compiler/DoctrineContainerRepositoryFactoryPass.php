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

namespace Sylius\Resource\Symfony\DependencyInjection\Compiler;

use Sylius\Resource\Symfony\DependencyInjection\Driver\Doctrine\DoctrineORMDriver;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Resolves given target entities with container parameters.
 * Usable only with *doctrine/orm* driver.
 */
final class DoctrineContainerRepositoryFactoryPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(DoctrineORMDriver::GENERIC_ENTITIES_PARAMETER)) {
            $container->setParameter(DoctrineORMDriver::GENERIC_ENTITIES_PARAMETER, []);
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\DoctrineContainerRepositoryFactoryPass::class, false)) {
    class_alias(DoctrineContainerRepositoryFactoryPass::class, \Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\DoctrineContainerRepositoryFactoryPass::class);
}
