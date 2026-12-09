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

namespace Sylius\Resource\Symfony\Form\Builder;

use Sylius\Resource\Metadata\MetadataInterface;
use Symfony\Component\Form\FormBuilderInterface;

interface DefaultFormBuilderInterface
{
    /**
     * @param array<string, mixed> $options
     */
    public function build(MetadataInterface $metadata, FormBuilderInterface $formBuilder, array $options): void;
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Form\Builder\DefaultFormBuilderInterface::class, false) && !interface_exists(\Sylius\Bundle\ResourceBundle\Form\Builder\DefaultFormBuilderInterface::class, false)) {
    class_alias(DefaultFormBuilderInterface::class, \Sylius\Bundle\ResourceBundle\Form\Builder\DefaultFormBuilderInterface::class);
}
