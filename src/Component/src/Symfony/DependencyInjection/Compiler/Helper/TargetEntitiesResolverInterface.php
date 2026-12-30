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

namespace Sylius\Resource\Symfony\DependencyInjection\Compiler\Helper;

interface TargetEntitiesResolverInterface
{
    /**
     * @return array Interface to class map.
     */
    public function resolve(array $resourcesConfiguration): array;
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\Helper\TargetEntitiesResolverInterface::class, false) && !interface_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\Helper\TargetEntitiesResolverInterface::class, false)) {
    class_alias(TargetEntitiesResolverInterface::class, \Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\Helper\TargetEntitiesResolverInterface::class);
}
