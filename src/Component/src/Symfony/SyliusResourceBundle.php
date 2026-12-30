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

namespace Sylius\Resource\Symfony;

use Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\RegisterFqcnControllersPass;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\RegisterResourceStateMachinePass;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\RegisterStateMachinePass;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\UnregisterFosRestDefinitionsPass;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Compiler\UnregisterHateoasDefinitionsPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\CsrfTokenManagerPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\DisableMetadataCachePass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\DoctrineContainerRepositoryFactoryPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\DoctrineTargetEntitiesResolverPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\FallbackToKernelDefaultLocalePass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\Helper\TargetEntitiesResolver;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\MetadataMutatorPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\PagerfantaBridgePass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterDefaultStateMachinePass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterFormBuilderPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyConstraintValidatorsPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyFormExtensionPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterResourceRepositoryPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterResourcesPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\TwigPass;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\WinzouStateMachinePass;
use Sylius\Resource\Symfony\DependencyInjection\FormerSystem;
use Sylius\Resource\Symfony\DependencyInjection\PagerfantaExtension;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class SyliusResourceBundle extends Bundle
{
    public const DRIVER_DOCTRINE_ORM = 'doctrine/orm';

    public const DRIVER_DOCTRINE_MONGODB_ODM = 'doctrine/mongodb-odm';

    public const DRIVER_DOCTRINE_PHPCR_ODM = 'doctrine/phpcr-odm';

    public const NO_DRIVER = false;

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new CsrfTokenManagerPass());
        $container->addCompilerPass(new DisableMetadataCachePass());
        $container->addCompilerPass(new FallbackToKernelDefaultLocalePass());
        $container->addCompilerPass(new DoctrineContainerRepositoryFactoryPass());
        $container->addCompilerPass(new DoctrineTargetEntitiesResolverPass(new TargetEntitiesResolver()), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1);
        $container->addCompilerPass(new MetadataMutatorPass());
        $container->addCompilerPass(new RegisterFormBuilderPass());
        $container->addCompilerPass(new RegisterResourceRepositoryPass());
        $container->addCompilerPass(new RegisterResourcesPass());
        $container->addCompilerPass(new RegisterDefaultStateMachinePass());
        $container->addCompilerPass(new TwigPass());
        $container->addCompilerPass(new WinzouStateMachinePass());

        if (FormerSystem::isInstalled()) {
            $container->addCompilerPass(new RegisterFqcnControllersPass());
            $container->addCompilerPass(new RegisterStateMachinePass());
            $container->addCompilerPass(new RegisterResourceStateMachinePass());
            $container->addCompilerPass(new UnregisterFosRestDefinitionsPass());
            $container->addCompilerPass(new UnregisterHateoasDefinitionsPass());
        }

        // Must run before the passes of the application, which may use the former ids, and again after them, as they may register services named after a class
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1024);
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);
        // Must run after the pass of the framework that registers the constraint validators
        $container->addCompilerPass(new RegisterLegacyConstraintValidatorsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);
        // Must run after the passes of the application, which may change the extensions of the form registry
        $container->addCompilerPass(new RegisterLegacyFormExtensionPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);

        $container->registerExtension(new PagerfantaExtension(true));
        $container->addCompilerPass(new PagerfantaBridgePass(true), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1); // Should run after all passes from BabDevPagerfantaBundle
    }

    public function getPath(): string
    {
        return \dirname(__DIR__, 2);
    }

    /**
     * @return string[]
     */
    public static function getAvailableDrivers(): array
    {
        return [
            self::DRIVER_DOCTRINE_ORM,
            self::DRIVER_DOCTRINE_MONGODB_ODM,
            self::DRIVER_DOCTRINE_PHPCR_ODM,
        ];
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\SyliusResourceBundle::class, false)) {
    class_alias(SyliusResourceBundle::class, \Sylius\Bundle\ResourceBundle\SyliusResourceBundle::class);
}
