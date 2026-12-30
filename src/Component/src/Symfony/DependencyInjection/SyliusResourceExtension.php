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

use Behat\Transliterator\Transliterator;
use Sylius\Bundle\ResourceBundle\Controller\ResourceController;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Doctrine\DoctrineODMDriver;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Doctrine\DoctrinePHPCRDriver;
use Sylius\Component\Resource\Factory\FactoryInterface as LegacyFactoryInterface;
use Sylius\Resource\Factory\Factory;
use Sylius\Resource\Factory\FactoryInterface;
use Sylius\Resource\FieldGuesser\FieldGuesserInterface;
use Sylius\Resource\Metadata\AsOperationMutator;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\AsResourceMutator;
use Sylius\Resource\Metadata\Metadata;
use Sylius\Resource\Metadata\OperationMutatorInterface;
use Sylius\Resource\Metadata\ResourceMetadata;
use Sylius\Resource\Metadata\ResourceMutatorInterface;
use Sylius\Resource\Reflection\ClassReflection;
use Sylius\Resource\Reflection\ReflectionClassRecursiveIterator;
use Sylius\Resource\State\ProcessorInterface;
use Sylius\Resource\State\ProviderInterface;
use Sylius\Resource\State\ResponderInterface;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Sylius\Resource\Symfony\DependencyInjection\Driver\Doctrine\DoctrineORMDriver;
use Sylius\Resource\Symfony\DependencyInjection\Driver\DriverProvider;
use Sylius\Resource\Symfony\Form\Type\DefaultResourceType;
use Sylius\Resource\Symfony\SyliusResourceBundle;
use Sylius\Resource\Twig\Context\Factory\ContextFactoryInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Finder\Finder;
use function Symfony\Component\String\u;

final class SyliusResourceExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration($this->getConfiguration([], $container), $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../../config'));

        $loader->load('services.php');

        $formerSystemLoader = null;
        if (FormerSystem::isInstalled()) {
            $formerSystemLoader = new PhpFileLoader($container, new FileLocator(FormerSystem::getConfigDirectory()));
            $formerSystemLoader->load('context.php');
            $formerSystemLoader->load('controller.php');
            $formerSystemLoader->load('routing.php');
            $formerSystemLoader->load('twig.php');

            $container->setAlias('sylius.resource_controller.authorization_checker', $config['authorization_checker']);
            $container->setAlias('sylius_resource.controller.authorization_checker', 'sylius.resource_controller.authorization_checker');
        }

        /** @var array<string, string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');
        if (array_key_exists('SyliusGridBundle', $bundles)) {
            $loader->load('services/integrations/grid.php');
            $formerSystemLoader?->load('grid.php');
        }

        if ($config['translation']['enabled']) {
            $loader->load('services/integrations/translation.php');

            $container->setAlias('sylius.translation_locale_provider', $config['translation']['locale_provider'])->setPublic(true);
            $container->setAlias('sylius_resource.translation_locale_provider', 'sylius.translation_locale_provider')->setPublic(true);
        }

        $container->setParameter('sylius.resource.mapping', $config['mapping']);
        $container->setParameter('sylius.resource.settings', $config['settings']);

        $routingPathBcLayer = $config['routing_path_bc_layer'] ?? null;

        if (null === $routingPathBcLayer) {
            $routingPathBcLayer = class_exists(Transliterator::class);
        }

        if ($routingPathBcLayer && !class_exists(Transliterator::class)) {
            throw new RuntimeException(sprintf('The routing path bc-layer is enabled but behat/transliterator package is not installed.'));
        }

        $container->setParameter('sylius.routing_path_bc_layer', $routingPathBcLayer);

        $container->setAlias('sylius.path_segment_name_generator', $config['path_segment_name_generator']);
        $container->setAlias('sylius_resource.path_segment_name_generator', 'sylius.path_segment_name_generator');

        $this->registerMetadataConfiguration($container, $config);
        $this->autoRegisterResources($config, $container);

        $this->loadPersistence($config['drivers'], $config['resources'], $loader, $formerSystemLoader, $container);

        if ($config['default_form']['field_guessing']) {
            $this->enableDefaultFormFieldGuessing($container);
        }
        $this->loadResources($config['resources'], $container);

        $this->registerBundleServiceAliases($container);

        $container->registerAttributeForAutoconfiguration(AsResource::class, static function (ChildDefinition $definition): void {
            $definition->addTag('container.excluded', [
                'source' => 'by #[AsResource] attribute',
            ]);
        });

        $container->registerAttributeForAutoconfiguration(
            AsResourceMutator::class,
            static function (ChildDefinition $definition, AsResourceMutator $attribute, \ReflectionClass $reflector): void {
                if (!is_a($reflector->name, ResourceMutatorInterface::class, true)) {
                    throw new RuntimeException(\sprintf('Resource mutator "%s" should implement %s', $reflector->name, ResourceMutatorInterface::class));
                }

                $definition->addTag('sylius.resource_mutator', [
                    'resourceClass' => $attribute->resourceClass,
                ]);
            },
        );

        $container->registerAttributeForAutoconfiguration(
            AsOperationMutator::class,
            static function (ChildDefinition $definition, AsOperationMutator $attribute, \ReflectionClass $reflector): void {
                if (!is_a($reflector->name, OperationMutatorInterface::class, true)) {
                    throw new RuntimeException(\sprintf('Operation mutator "%s" should implement %s', $reflector->name, OperationMutatorInterface::class));
                }

                $definition->addTag('sylius.operation_mutator', [
                    'operationName' => $attribute->operationName,
                ]);
            },
        );

        $container->registerForAutoconfiguration(ProviderInterface::class)
            ->addTag('sylius.state_provider')
        ;

        $container->registerForAutoconfiguration(ProcessorInterface::class)
            ->addTag('sylius.state_processor')
        ;

        $container->registerForAutoconfiguration(ResponderInterface::class)
            ->addTag('sylius.state_responder')
        ;

        $container->registerForAutoconfiguration(FactoryInterface::class)
            ->addTag('sylius.resource_factory')
        ;

        $container->registerForAutoconfiguration(LegacyFactoryInterface::class)
            ->addTag('sylius.resource_factory')
        ;

        $container->registerForAutoconfiguration(ContextFactoryInterface::class)
            ->addTag('sylius.twig_context_factory')
        ;

        $container->registerForAutoconfiguration(FieldGuesserInterface::class)
            ->addTag('sylius_resource.field_guesser')
        ;

        $container->addObjectResource(Metadata::class);
        $container->addObjectResource(DriverProvider::class);
        $container->addObjectResource(DoctrineORMDriver::class);

        if (FormerSystem::isInstalled()) {
            $container->addObjectResource(DoctrineODMDriver::class);
            $container->addObjectResource(DoctrinePHPCRDriver::class);
        }
    }

    /**
     * Keeps the targets of the bundle's aliases named after a class of the "Sylius\Resource" namespace,
     * so that RegisterLegacyServiceAliasesPass can tell them from the aliases overridden by the application.
     * Will be removed in 2.0, with the "Sylius\Bundle\ResourceBundle" aliases.
     */
    private function registerBundleServiceAliases(ContainerBuilder $container): void
    {
        $aliases = [];
        foreach ($container->getAliases() as $id => $alias) {
            if (str_starts_with($id, 'Sylius\\Resource\\')) {
                $aliases[$id] = (string) $alias;
            }
        }

        $container->setParameter(RegisterLegacyServiceAliasesPass::BUNDLE_ALIASES_PARAMETER, $aliases);
    }

    /**
     * Replaces the Doctrine ORM default form builder with the one based on the field guessers.
     */
    private function enableDefaultFormFieldGuessing(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('sylius.form_builder.default')) {
            return;
        }

        $container->getDefinition('sylius.form_builder.default')->clearTag('sylius.default_resource_form.builder');
        $container->getDefinition('sylius_resource.form_builder.field_guessing')->addTag('sylius.default_resource_form.builder', ['type' => SyliusResourceBundle::DRIVER_DOCTRINE_ORM]);
    }

    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        $configuration = new Configuration();

        $container->addObjectResource($configuration);

        return $configuration;
    }

    public function prepend(ContainerBuilder $container): void
    {
        $config = ['body_listener' => ['enabled' => true]];
        $container->prependExtensionConfig('fos_rest', $config);
    }

    private function autoRegisterResources(array &$config, ContainerBuilder $container): void
    {
        /** @var array $resources */
        $resources = $config['resources'];

        /** @var array $mapping */
        $mapping = $container->getParameter('sylius.resource.mapping');
        $paths = $mapping['paths'] ?? [];

        foreach (ReflectionClassRecursiveIterator::getReflectionClassesFromDirectories($paths) as $reflectionClass) {
            $className = $reflectionClass->getName();
            $resourceAttributes = ClassReflection::getClassAttributes($className, AsResource::class);

            foreach ($resourceAttributes as $resourceAttribute) {
                /** @var AsResource $resource */
                $resource = $resourceAttribute->newInstance();
                $resourceMetadata = $resource->toMetadata();
                $resourceAlias = $this->getResourceAlias($resourceMetadata, $className);

                if ($resources[$resourceAlias] ?? false) {
                    continue;
                }

                $resources[$resourceAlias] = [
                    'classes' => [
                        'model' => $className,
                        ...(FormerSystem::isInstalled() ? ['controller' => ResourceController::class] : []),
                        'factory' => Factory::class,
                        'form' => DefaultResourceType::class,
                    ],
                    'driver' => $resourceMetadata->getDriver() ?? SyliusResourceBundle::DRIVER_DOCTRINE_ORM,
                ];
            }
        }

        $config['resources'] = $resources;
    }

    /** @param class-string $className */
    private function getResourceAlias(ResourceMetadata $resource, string $className): string
    {
        $alias = $resource->getAlias();
        $applicationName = $resource->getApplicationName() ?? 'app';

        if (null !== $alias) {
            return $alias;
        }

        $reflectionClass = new \ReflectionClass($className);

        $shortName = $reflectionClass->getShortName();
        $suffix = 'Resource';
        if (str_ends_with($shortName, $suffix)) {
            $shortName = substr($shortName, 0, strlen($shortName) - strlen($suffix));
        }

        return u($applicationName)->snake()->toString() . '.' . u($shortName)->snake()->toString();
    }

    /**
     * @param array<string, array{driver?: string|false}> $resources
     */
    private function loadPersistence(array $drivers, array $resources, LoaderInterface $loader, ?LoaderInterface $formerSystemLoader, ContainerBuilder $container): void
    {
        $availableDrivers = $this->getAvailableDrivers($container);

        // Enable all available drivers if there is no configured drivers
        $drivers = [] !== $drivers ? $drivers : $availableDrivers;

        $resourceDrivers = $this->getResourceDrivers($resources);

        $this->checkConfiguredDrivers($drivers, $availableDrivers, $resourceDrivers);

        $integrateDoctrine = array_reduce($drivers, function (bool $result, string $driver): bool {
            return $result || in_array($driver, [SyliusResourceBundle::DRIVER_DOCTRINE_ORM, SyliusResourceBundle::DRIVER_DOCTRINE_PHPCR_ODM, SyliusResourceBundle::DRIVER_DOCTRINE_MONGODB_ODM], true);
        }, false);

        if ($integrateDoctrine) {
            $loader->load('services/integrations/doctrine.php');
        }

        foreach ($drivers as $driver) {
            if (in_array($driver, [SyliusResourceBundle::DRIVER_DOCTRINE_PHPCR_ODM, SyliusResourceBundle::DRIVER_DOCTRINE_MONGODB_ODM], true)) {
                trigger_deprecation(
                    'sylius/resource-bundle',
                    '1.3',
                    'The "%s" driver is deprecated. Doctrine MongoDB and PHPCR will no longer be supported in 2.0.',
                    $driver,
                );
            }

            // Only Doctrine drivers need service integration file
            if (!str_starts_with($driver, 'doctrine')) {
                continue;
            }

            if (SyliusResourceBundle::DRIVER_DOCTRINE_ORM === $driver) {
                $loader->load('services/integrations/doctrine/orm.php');

                continue;
            }

            $formerSystemLoader?->load(sprintf('%s.php', $driver));
        }
    }

    /**
     * @param array<string, array{driver?: string|false}> $resources
     *
     * @return array<string, string>
     */
    private function getResourceDrivers(array $resources): array
    {
        $resourceDrivers = array_map(function (array $resource): string|false {
            return $resource['driver'] ?? false;
        }, $resources);

        // Remove resources with disabled driver
        return array_filter($resourceDrivers, function (string|false $driver): bool {
            return false !== $driver;
        });
    }

    private function getAvailableDrivers(ContainerBuilder $container): array
    {
        $availableDrivers = [];

        if ($container::willBeAvailable(SyliusResourceBundle::DRIVER_DOCTRINE_ORM, \Doctrine\ORM\EntityManagerInterface::class, ['doctrine/doctrine-bundle'])) {
            $availableDrivers[] = SyliusResourceBundle::DRIVER_DOCTRINE_ORM;
        }

        // The Doctrine ODM drivers belong to the former system
        if (!FormerSystem::isInstalled()) {
            return $availableDrivers;
        }

        if ($container::willBeAvailable(SyliusResourceBundle::DRIVER_DOCTRINE_PHPCR_ODM, \Doctrine\ODM\PHPCR\Document\Resource::class, ['doctrine/doctrine-bundle'])) {
            $availableDrivers[] = SyliusResourceBundle::DRIVER_DOCTRINE_PHPCR_ODM;
        }

        if ($container::willBeAvailable(SyliusResourceBundle::DRIVER_DOCTRINE_MONGODB_ODM, \Doctrine\ODM\MongoDB\DocumentManager::class, ['doctrine/doctrine-bundle'])) {
            $availableDrivers[] = SyliusResourceBundle::DRIVER_DOCTRINE_MONGODB_ODM;
        }

        return $availableDrivers;
    }

    /**
     * @param string[] $configuredDrivers
     * @param string[] $availableDrivers
     * @param array<string, string> $resourceDrivers
     */
    private function checkConfiguredDrivers(array $configuredDrivers, array $availableDrivers, array $resourceDrivers): void
    {
        foreach ($configuredDrivers as $driver) {
            if (!in_array($driver, $availableDrivers, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Driver "%s" is configured, but this driver is not available. Try running "composer require %s"',
                    $driver,
                    $this->getDriverPackage($driver),
                ));
            }
        }

        foreach ($resourceDrivers as $resource => $driver) {
            if (!in_array($driver, $availableDrivers, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Resource "%s" uses drivers "%s", but this driver is not available. Try running "composer require %s"',
                    $resource,
                    $driver,
                    $this->getDriverPackage($driver),
                ));
            }

            if (!in_array($driver, $configuredDrivers, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Resource "%s" uses drivers "%s", but this driver is not enabled. Try adding "%s" in sylius_resource.drivers option',
                    $resource,
                    $driver,
                    $driver,
                ));
            }
        }
    }

    private function getDriverPackage(string $driver): string
    {
        $isFormerDriver = in_array($driver, [SyliusResourceBundle::DRIVER_DOCTRINE_MONGODB_ODM, SyliusResourceBundle::DRIVER_DOCTRINE_PHPCR_ODM], true);

        return $isFormerDriver && !FormerSystem::isInstalled() ? 'sylius/resource-bundle' : $driver;
    }

    private function loadResources(array $loadedResources, ContainerBuilder $container): void
    {
        /** @var array<string, array> $resources */
        $resources = $container->hasParameter('sylius.resources') ? $container->getParameter('sylius.resources') : [];

        foreach ($loadedResources as $alias => $resourceConfig) {
            $metadata = Metadata::fromAliasAndConfiguration($alias, $resourceConfig);

            $resources[$alias] = $resourceConfig;
            $container->setParameter('sylius.resources', $resources);

            if ($metadata->getDriver()) {
                DriverProvider::get($metadata)->load($container, $metadata);
            }

            if ($metadata->hasParameter('translation')) {
                $alias .= '_translation';
                $resourceConfig = array_merge(['driver' => $resourceConfig['driver']], $resourceConfig['translation']);

                $resources[$alias] = $resourceConfig;
                $container->setParameter('sylius.resources', $resources);

                $metadata = Metadata::fromAliasAndConfiguration($alias, $resourceConfig);

                if ($metadata->getDriver()) {
                    DriverProvider::get($metadata)->load($container, $metadata);
                }
            }
        }
    }

    private function registerMetadataConfiguration(ContainerBuilder $container, array $config): void
    {
        $resources = $this->getResourceFilesToWatch($container, $config);

        $container->getDefinition('sylius.metadata.resource_extractor.php_file')->replaceArgument(0, $resources);
    }

    private function getResourceFilesToWatch(ContainerBuilder $container, array $config): array
    {
        $files = [];

        /** @var string $path */
        foreach ($config['mapping']['imports'] ?? [] as $path) {
            if (is_dir($path)) {
                foreach (Finder::create()->followLinks()->files()->in($path)->name('/\.php$/')->sortByName() as $file) {
                    $files[] = $file->getRealPath();
                }

                $container->addResource(new DirectoryResource($path, '/\.php$/'));

                continue;
            }

            if ($container->fileExists($path, false)) {
                if (!str_ends_with($path, '.php')) {
                    throw new RuntimeException(\sprintf('Unsupported mapping type in "%s", supported type is PHP.', $path));
                }

                $files[] = $path;

                continue;
            }

            throw new RuntimeException(\sprintf('Could not open file or directory "%s".', $path));
        }

        return $files;
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\SyliusResourceExtension::class, false)) {
    class_alias(SyliusResourceExtension::class, \Sylius\Bundle\ResourceBundle\DependencyInjection\SyliusResourceExtension::class);
}
