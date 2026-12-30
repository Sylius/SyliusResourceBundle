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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sylius\Bundle\ResourceBundle\Routing\CrudRoutesAttributesLoader;
use Sylius\Bundle\ResourceBundle\Routing\ResourceLoader;
use Sylius\Bundle\ResourceBundle\Routing\RouteAttributesFactory;
use Sylius\Bundle\ResourceBundle\Routing\RouteAttributesFactoryInterface;
use Sylius\Bundle\ResourceBundle\Routing\RouteFactory;
use Sylius\Bundle\ResourceBundle\Routing\RoutesAttributesLoader;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.routing.loader.resource', ResourceLoader::class)
        ->private()
        ->args([
            service('sylius.resource_registry'),
            inline_service(RouteFactory::class),
            '%kernel.environment%',
            '%sylius.routing_path_bc_layer%',
        ])
        ->tag('routing.loader')
        ->deprecate('sylius/resource', '1.13', 'The "%service_id%" service is deprecated since sylius/resource-bundle 1.13 and will be removed in sylius/resource-bundle 2.0. Use "sylius.symfony.routing.loader.resource" instead.');

    $services->alias(ResourceLoader::class, 'sylius.routing.loader.resource')
        ->private();

    $services->set('sylius.routing.loader.crud_routes_attributes', CrudRoutesAttributesLoader::class)
        ->private()
        ->args([
            '%sylius.resource.mapping%',
            service('sylius.routing.loader.resource'),
        ])
        ->tag('routing.route_loader');

    $services->alias('sylius_resource.routing.loader.crud_routes_attributes', 'sylius.routing.loader.crud_routes_attributes')
        ->private();
    $services->alias(CrudRoutesAttributesLoader::class, 'sylius.routing.loader.crud_routes_attributes')
        ->private();

    $services->set('sylius.routing.loader.routes_attributes', RoutesAttributesLoader::class)
        ->private()
        ->args([
            '%sylius.resource.mapping%',
            service('sylius.routing.factory.route_attributes'),
            service('sylius.routing.factory.attributes_operation_route'),
        ])
        ->tag('routing.route_loader')
        ->deprecate('sylius/resource', '1.13', 'The "%service_id%" service is deprecated since sylius/resource-bundle 1.13 and will be removed in sylius/resource-bundle 2.0. Use "sylius.symfony.routing.loader.resource" instead.');

    $services->alias(RoutesAttributesLoader::class, 'sylius.routing.loader.routes_attributes')
        ->private();

    $services->set('sylius.routing.factory.route_attributes', RouteAttributesFactory::class)
        ->private();

    $services->alias('sylius_resource.routing.factory.route_attributes', 'sylius.routing.factory.route_attributes')
        ->private();
    $services->alias(RouteAttributesFactoryInterface::class, 'sylius.routing.factory.route_attributes');
};
