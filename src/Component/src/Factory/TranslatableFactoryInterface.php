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

namespace Sylius\Resource\Factory;

/**
 * @template T of object
 */
interface TranslatableFactoryInterface extends FactoryInterface
{
    /**
     * @return T
     */
    public function createNew();
}

if (!class_exists(\Sylius\Component\Resource\Factory\TranslatableFactoryInterface::class, false) && !interface_exists(\Sylius\Component\Resource\Factory\TranslatableFactoryInterface::class, false)) {
    class_alias(TranslatableFactoryInterface::class, \Sylius\Component\Resource\Factory\TranslatableFactoryInterface::class);
}
