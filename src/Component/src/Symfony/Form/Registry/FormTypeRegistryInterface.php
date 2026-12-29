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

namespace Sylius\Resource\Symfony\Form\Registry;

interface FormTypeRegistryInterface
{
    public function add(string $identifier, string $typeIdentifier, string $formType): void;

    public function get(string $identifier, string $typeIdentifier): ?string;

    public function has(string $identifier, string $typeIdentifier): bool;
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface::class, false) && !interface_exists(\Sylius\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface::class, false)) {
    class_alias(FormTypeRegistryInterface::class, \Sylius\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface::class);
}
