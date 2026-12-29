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

use Sylius\Resource\Context\Initiator\RequestContextInitiator;
use Sylius\Resource\Context\Initiator\RequestContextInitiatorInterface;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius.context.initiator.request_context', RequestContextInitiator::class);

    $services->alias('sylius_resource.context.initiator.request_context', 'sylius.context.initiator.request_context');
    $services->alias(RequestContextInitiatorInterface::class, 'sylius.context.initiator.request_context');
};
