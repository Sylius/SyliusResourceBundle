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

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Finds the constraint validators that an application registers with a former "Sylius\Bundle\ResourceBundle" name:
 * the validator component matches them by name, which class aliases do not resolve.
 *
 * Will be removed in 2.0, with the "Sylius\Bundle\ResourceBundle" aliases.
 */
final class RegisterLegacyConstraintValidatorsPass implements CompilerPassInterface
{
    private const NAMESPACE = 'Sylius\\Resource\\Symfony\\Validator\\';

    private const LEGACY_NAMESPACE = 'Sylius\\Bundle\\ResourceBundle\\Validator\\';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('validator.validator_factory')) {
            return;
        }

        $locator = $container->getDefinition('validator.validator_factory')->getArgument(0);
        if (!$locator instanceof Reference || !$container->hasDefinition((string) $locator)) {
            return;
        }

        $locatorDefinition = $container->getDefinition((string) $locator);
        /** @var array<string, mixed> $validators */
        $validators = $locatorDefinition->getArgument(0);

        foreach (['DisabledValidator', 'EnabledValidator', 'UniqueWithinCollectionConstraintValidator'] as $name) {
            $validator = $validators[self::NAMESPACE . $name] ?? $validators[self::LEGACY_NAMESPACE . $name] ?? null;
            if (null === $validator) {
                continue;
            }

            $validators += [self::NAMESPACE . $name => $validator, self::LEGACY_NAMESPACE . $name => $validator];
        }

        $locatorDefinition->replaceArgument(0, $validators);
    }
}
