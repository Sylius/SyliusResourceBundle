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

use Sylius\Bundle\ResourceBundle\Command\StubMakeResourceCommand;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius_resource.console.command.stub_make_resource', StubMakeResourceCommand::class)
        ->private()
        ->tag('console.command');
};
