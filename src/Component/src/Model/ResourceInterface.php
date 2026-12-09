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

namespace Sylius\Resource\Model;

interface ResourceInterface
{
    /** @psalm-suppress MissingReturnType */
    public function getId();
}

if (!class_exists(\Sylius\Component\Resource\Model\ResourceInterface::class, false) && !interface_exists(\Sylius\Component\Resource\Model\ResourceInterface::class, false)) {
    class_alias(ResourceInterface::class, \Sylius\Component\Resource\Model\ResourceInterface::class);
}
