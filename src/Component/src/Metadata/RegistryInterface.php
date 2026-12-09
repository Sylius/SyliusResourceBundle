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

namespace Sylius\Resource\Metadata;

/**
 * Interface for the registry of all resources.
 */
interface RegistryInterface
{
    /**
     * @return iterable|MetadataInterface[]
     */
    public function getAll(): iterable;

    /**
     * @throws \InvalidArgumentException
     */
    public function get(string $alias): MetadataInterface;

    /**
     * @throws \InvalidArgumentException
     */
    public function getByClass(string $className): MetadataInterface;

    public function add(MetadataInterface $metadata): void;

    public function addFromAliasAndConfiguration(string $alias, array $configuration): void;
}

if (!class_exists(\Sylius\Component\Resource\Metadata\RegistryInterface::class, false) && !interface_exists(\Sylius\Component\Resource\Metadata\RegistryInterface::class, false)) {
    class_alias(RegistryInterface::class, \Sylius\Component\Resource\Metadata\RegistryInterface::class);
}
