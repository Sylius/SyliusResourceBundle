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

use Sylius\Resource\Doctrine\Common\State\PersistProcessor;
use Sylius\Resource\Doctrine\Common\State\RemoveProcessor;
use Sylius\Resource\Doctrine\ResourceMappingDriverChain;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    // Kept under its former id until 2.0, so that the applications decorating or overriding it keep working
    $services->set('Sylius\\Bundle\\ResourceBundle\\Doctrine\\ResourceMappingDriverChain', ResourceMappingDriverChain::class)
        ->public()
        ->decorate('doctrine.orm.default_metadata_driver')
        ->args([
            service('.inner'),
            service('sylius.resource_registry'),
        ]);

    $services->alias(ResourceMappingDriverChain::class, 'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ResourceMappingDriverChain')
        ->public();
    $services->alias('sylius_resource.doctrine.mapping_driver_chain', 'Sylius\\Bundle\\ResourceBundle\\Doctrine\\ResourceMappingDriverChain');

    $services->set(PersistProcessor::class)
        ->args([service('doctrine')])
        ->tag('sylius.state_processor');

    $services->set(RemoveProcessor::class)
        ->args([service('doctrine')])
        ->tag('sylius.state_processor');
};
