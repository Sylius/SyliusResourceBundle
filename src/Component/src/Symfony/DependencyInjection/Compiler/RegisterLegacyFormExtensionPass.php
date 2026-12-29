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

use Sylius\Resource\Symfony\Form\Extension\LegacyFormExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Will be removed in 2.0, with the "Sylius\Bundle\ResourceBundle" aliases.
 */
final class RegisterLegacyFormExtensionPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('form.registry') || !$container->hasDefinition('form.extension')) {
            return;
        }

        $registry = $container->getDefinition('form.registry');
        /** @var array<int, mixed> $extensions */
        $extensions = $registry->getArgument(0);

        $container->register('sylius_resource.form.extension.legacy', LegacyFormExtension::class)
            ->setArguments([new Reference('form.extension')])
        ;

        $registry->replaceArgument(0, [...$extensions, new Reference('sylius_resource.form.extension.legacy')]);
    }
}
