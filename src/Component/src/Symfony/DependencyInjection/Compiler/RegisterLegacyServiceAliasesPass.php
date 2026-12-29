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
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Pairs the service ids named after a class of the "Sylius\Resource" namespace with their former
 * "Sylius\Bundle\ResourceBundle" ids:
 * when only one id of a pair exists, the other one becomes an alias to it.
 *
 * - "Sylius\Resource\..." only: the former id becomes a deprecated alias, as autowiring uses the type as written in the code,
 *   which class aliases do not resolve;
 * - the former id only, such as a service registered by an application with the former name:
 *   the new id becomes an alias, so the bundle's references to the new id find it;
 * - both, when the application overrides the former id of one of the bundle's aliases: the bundle's alias
 *   with the new id follows the override, as both names designated the same service before the move.
 *   An alias that the application overrides with the new id is left untouched.
 *
 * The decorations that target an id of a pair are applied to the service, and the bindings of a type to both of its names.
 * It runs twice: early, so that the other passes find the former ids, and late, to see what these passes registered.
 *
 * Will be removed in 2.0, with the aliases of the former names.
 */
final class RegisterLegacyServiceAliasesPass implements CompilerPassInterface
{
    /** @internal */
    public const BUNDLE_ALIASES_PARAMETER = '.sylius_resource.bundle_aliases';

    /** The classes of the bundle that services are named after, or autowired by, before they moved to the component */
    private const LEGACY_NAMES = [
        'Sylius\\Bundle\\ResourceBundle\\Command\\DebugResourceCommand' => 'Sylius\\Resource\\Symfony\\Command\\DebugResourceCommand',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\ContainerRepositoryFactory' => 'Sylius\\Resource\\Doctrine\\ORM\\ContainerRepositoryFactory',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\EntityRepository' => 'Sylius\\Resource\\Doctrine\\ORM\\EntityRepository',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\Form\\Builder\\DefaultFormBuilder' => 'Sylius\\Resource\\Doctrine\\ORM\\Form\\Builder\\DefaultFormBuilder',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\ResourceLogEntryRepository' => 'Sylius\\Resource\\Doctrine\\ORM\\ResourceLogEntryRepository',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\ResourceLogEntryRepositoryInterface' => 'Sylius\\Resource\\Doctrine\\ORM\\ResourceLogEntryRepositoryInterface',
        'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ResourceMappingDriverChain' => 'Sylius\\Resource\\Doctrine\\ResourceMappingDriverChain',
        'Sylius\\Bundle\\ResourceBundle\\EventListener\\ORMMappedSuperClassSubscriber' => 'Sylius\\Resource\\Doctrine\\ORM\\EventListener\\ORMMappedSuperClassSubscriber',
        'Sylius\\Bundle\\ResourceBundle\\EventListener\\ORMRepositoryClassSubscriber' => 'Sylius\\Resource\\Doctrine\\ORM\\EventListener\\ORMRepositoryClassSubscriber',
        'Sylius\\Bundle\\ResourceBundle\\EventListener\\ORMTranslatableListener' => 'Sylius\\Resource\\Doctrine\\ORM\\EventListener\\ORMTranslatableListener',
        'Sylius\\Bundle\\ResourceBundle\\ExpressionLanguage\\ExpressionLanguage' => 'Sylius\\Resource\\Symfony\\ExpressionLanguage\\ExpressionLanguage',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Extension\\CollectionTypeExtension' => 'Sylius\\Resource\\Symfony\\Form\\Extension\\CollectionTypeExtension',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Registry\\FormTypeRegistry' => 'Sylius\\Resource\\Symfony\\Form\\Registry\\FormTypeRegistry',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Registry\\FormTypeRegistryInterface' => 'Sylius\\Resource\\Symfony\\Form\\Registry\\FormTypeRegistryInterface',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\AbstractResourceType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\AbstractResourceType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\ArchivableType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\ArchivableType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\DefaultResourceType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\DefaultResourceType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\FixedCollectionType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\FixedCollectionType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\ResourceAutocompleteChoiceType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\ResourceAutocompleteChoiceType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\ResourceToIdentifierType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\ResourceToIdentifierType',
        'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\ResourceTranslationsType' => 'Sylius\\Resource\\Symfony\\Form\\Type\\ResourceTranslationsType',
        'Sylius\\Bundle\\ResourceBundle\\Storage\\CookieStorage' => 'Sylius\\Resource\\Storage\\CookieStorage',
        'Sylius\\Bundle\\ResourceBundle\\Storage\\SessionStorage' => 'Sylius\\Resource\\Storage\\SessionStorage',
    ];

    public function process(ContainerBuilder $container): void
    {
        /** @var array<string, string> $bundleAliases */
        $bundleAliases = $container->hasParameter(self::BUNDLE_ALIASES_PARAMETER) ? $container->getParameter(self::BUNDLE_ALIASES_PARAMETER) : [];

        /** @var array<string, bool> $ids */
        $ids = [];
        foreach ($container->getDefinitions() as $id => $definition) {
            $ids[$id] = $definition->isPublic();
        }
        foreach ($container->getAliases() as $id => $alias) {
            $ids[$id] = $alias->isPublic();
        }

        foreach ($ids as $id => $public) {
            $newId = $this->getNewId($id);
            if (null !== $newId) {
                if (!$container->has($newId)) {
                    // The service has been removed since the first run
                    if ($this->isAliasOf($container, $id, $newId)) {
                        $container->removeAlias($id);

                        continue;
                    }

                    $container->setAlias($newId, $this->getAliasTarget($container, $id))->setPublic($public);
                }

                continue;
            }

            $legacyId = $this->getLegacyId($id);
            if (null === $legacyId) {
                continue;
            }

            if ($container->has($legacyId)) {
                if ($this->isOverriddenByTheLegacyId($container, $id, $legacyId, $bundleAliases)) {
                    $container->setAlias($id, $legacyId)->setPublic($public);
                }

                continue;
            }

            // The service has been removed since the first run
            if ($this->isAliasOf($container, $id, $legacyId)) {
                $container->removeAlias($id);

                continue;
            }

            $container
                ->setAlias($legacyId, $this->getAliasTarget($container, $id))
                ->setPublic($public)
                ->setDeprecated('sylius/resource-bundle', '1.15', \sprintf('The "%%alias_id%%" service alias is deprecated, use "%s" instead.', $id))
            ;
        }

        foreach ($container->getDefinitions() as $definition) {
            $this->decorateTheServiceId($container, $definition);
            $this->bindBothTypes($definition);
        }
    }

    /**
     * Decorating an alias only replaces this alias: the services that inject the other id of the pair would not get the decorator.
     */
    private function decorateTheServiceId(ContainerBuilder $container, Definition $definition): void
    {
        /** @var array{0: string, 1: string|null, 2: int, 3?: int}|null $decoratedService */
        $decoratedService = $definition->getDecoratedService();
        if (null === $decoratedService) {
            return;
        }

        $otherId = $this->getNewId($decoratedService[0]) ?? $this->getLegacyId($decoratedService[0]);
        if (null === $otherId || !$this->isAliasOf($container, $decoratedService[0], $otherId)) {
            return;
        }

        $definition->setDecoratedService(
            $otherId,
            $decoratedService[1],
            $decoratedService[2],
            $decoratedService[3] ?? ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE,
        );
    }

    /**
     * The bindings match the types as written in the code, which class aliases do not resolve.
     */
    private function bindBothTypes(Definition $definition): void
    {
        $bindings = $definition->getBindings();
        $otherBindings = [];

        foreach ($bindings as $key => $binding) {
            $parts = explode(' ', $key, 2);
            $otherType = $this->getNewId($parts[0]) ?? $this->getLegacyId($parts[0]);
            if (null === $otherType) {
                continue;
            }

            $parts[0] = $otherType;
            // The same argument is shared, so that using one of the names is enough for the binding to be used
            $otherBindings[implode(' ', $parts)] = $binding;
        }

        if ([] !== $otherBindings) {
            $definition->setBindings($bindings + $otherBindings);
        }
    }

    /**
     * Autowiring an intersection type requires that the aliases of its types for the argument have the same direct target.
     */
    private function getAliasTarget(ContainerBuilder $container, string $id): string
    {
        return str_contains($id, ' ') && $container->hasAlias($id) ? (string) $container->getAlias($id) : $id;
    }

    private function isAliasOf(ContainerBuilder $container, string $id, string $target): bool
    {
        return $container->hasAlias($id) && $target === (string) $container->getAlias($id);
    }

    private function getNewId(string $legacyId): ?string
    {
        return $this->rename($legacyId, self::LEGACY_NAMES);
    }

    private function getLegacyId(string $id): ?string
    {
        return $this->rename($id, array_flip(self::LEGACY_NAMES));
    }

    /**
     * Renames the class of an id, that may be followed by the name of an argument,
     * such as "Sylius\Resource\Doctrine\ORM\EntityRepository $bookRepository".
     *
     * @param array<string, string> $names
     */
    private function rename(string $id, array $names): ?string
    {
        if (1 !== preg_match('/^(\.?)([^ ]+)( .+)?$/', $id, $matches) || !isset($names[$matches[2]])) {
            return null;
        }

        return $matches[1] . $names[$matches[2]] . ($matches[3] ?? '');
    }

    /**
     * @param array<string, string> $bundleAliases
     */
    private function isOverriddenByTheLegacyId(ContainerBuilder $container, string $id, string $legacyId, array $bundleAliases): bool
    {
        if (!isset($bundleAliases[$id]) || !$container->hasAlias($id)) {
            return false;
        }

        // The application overrode the new id, or the bundle keeps the service under its legacy id
        $target = (string) $container->getAlias($id);
        if ($target !== $bundleAliases[$id] || $target === $legacyId) {
            return false;
        }

        // The legacy id is an alias to the new one: repointing the new id would make a circular reference
        $seen = [];
        for ($legacyTarget = $legacyId; $container->hasAlias($legacyTarget) && !isset($seen[$legacyTarget]); $legacyTarget = (string) $container->getAlias($legacyTarget)) {
            if ($legacyTarget === $id) {
                return false;
            }
            $seen[$legacyTarget] = true;
        }

        return true;
    }
}
