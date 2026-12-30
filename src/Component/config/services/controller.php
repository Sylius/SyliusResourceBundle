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

use Sylius\Resource\Symfony\Controller\MainController;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius.main_controller', MainController::class)
        ->args([
            service('sylius.resource_metadata_operation.initiator.http_operation'),
            service('sylius.context.initiator.request_context'),
            service('sylius.state_provider.main'),
            service('sylius.state_processor.main'),
        ])
        ->tag('controller.service_arguments');

    $services->alias('sylius_resource.main_controller', 'sylius.main_controller');
};
