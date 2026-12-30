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

namespace Sylius\Resource\Symfony\DependencyInjection;

use Sylius\Bundle\ResourceBundle\Controller\ResourceController;

/**
 * The former system (the ResourceController, its routing and the Doctrine ODM drivers) is only available with the sylius/resource-bundle package.
 *
 * Will be removed in 2.0, with this package.
 *
 * @internal
 */
final class FormerSystem
{
    public static function isInstalled(): bool
    {
        return class_exists(ResourceController::class);
    }

    public static function getConfigDirectory(): string
    {
        return \dirname((string) (new \ReflectionClass(ResourceController::class))->getFileName(), 2) . '/config';
    }
}
