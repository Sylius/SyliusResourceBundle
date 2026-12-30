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

use Sylius\Bundle\ResourceBundle\Maker\MakeResource;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius_resource.maker.resource', MakeResource::class)
        ->private()
        ->args([
            '$projectDir' => param('kernel.project_dir'),
            '$mapping' => param('sylius.resource.mapping'),
            '$resourceRegistry' => service('sylius.resource_registry'),
            '$managerRegistry' => service('doctrine')->nullOnInvalid(),
        ])
        ->tag('maker.command');
};
