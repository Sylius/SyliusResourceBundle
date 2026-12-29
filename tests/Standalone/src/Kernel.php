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

namespace Standalone;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Sylius\Bundle\GridBundle\SyliusGridBundle;
use Sylius\Resource\Symfony\SyliusResourceBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        yield new SyliusGridBundle();
        yield new SyliusResourceBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'standalone',
            'test' => true,
            'http_method_override' => true,
            'default_locale' => 'en',
            'form' => ['csrf_protection' => ['enabled' => false]],
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
        ]);
        $container->extension('doctrine', [
            'dbal' => ['url' => 'sqlite:///%kernel.project_dir%/var/standalone.db'],
            'orm' => [
                'mappings' => [
                    'Standalone' => [
                        'type' => 'attribute',
                        'dir' => '%kernel.project_dir%/src/Entity',
                        'prefix' => 'Standalone\\Entity',
                    ],
                ],
            ],
        ]);
        $container->extension('sylius_resource', [
            'mapping' => ['paths' => ['%kernel.project_dir%/src/Entity']],
        ]);

        $container->services()
            ->defaults()->autowire()->autoconfigure()
            ->load('Standalone\\Grid\\', __DIR__ . '/Grid/')
        ;
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('sylius.symfony.routing.loader.resource', 'service');
    }
}
