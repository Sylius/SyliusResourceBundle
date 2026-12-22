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

use Sylius\Bundle\ResourceBundle\Command\ResourceTuiCommand;
use Sylius\Bundle\ResourceBundle\Form\Type\DefaultResourceType;
use Sylius\Resource\Tui\ResourceBrowser;
use Sylius\Resource\Tui\ResourceBrowserInterface;
use Sylius\Resource\Tui\ResourceOperations;
use Sylius\Resource\Tui\ResourceOperationsInterface;
use Sylius\Resource\Tui\ResourceWriter;
use Sylius\Resource\Tui\ResourceWriterInterface;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius_resource.tui.operations', ResourceOperations::class)
        ->args([
            service('sylius.metadata.resource_class_list.factory'),
            service('sylius.resource_metadata_collection.factory'),
            service('sylius_grid.tui.form_inputs'),
        ]);

    $services->alias(ResourceOperationsInterface::class, 'sylius_resource.tui.operations');

    $services->set('sylius_resource.tui.writer', ResourceWriter::class)
        ->args([
            service('sylius.form.factory'),
            service('sylius_grid.tui.form_inputs'),
            service('sylius.state_factory'),
            service('sylius.state_processor.locator'),
            DefaultResourceType::class,
            service('request_stack'),
            param('form.type_extension.csrf.enabled'),
            service('translator')->nullOnInvalid(),
            service('sylius.state_provider.locator'),
            service('property_accessor'),
            service('sylius.state_machine.operation')->nullOnInvalid(),
            service('doctrine')->nullOnInvalid(),
        ]);

    $services->alias(ResourceWriterInterface::class, 'sylius_resource.tui.writer');

    $services->set('sylius_resource.tui.browser', ResourceBrowser::class)
        ->args([
            service('sylius_resource.tui.operations'),
            service('sylius_resource.tui.writer'),
            service('sylius_grid.tui.page_loader'),
            service('sylius_grid.tui.object_properties'),
        ]);

    $services->alias(ResourceBrowserInterface::class, 'sylius_resource.tui.browser');

    $services->set('sylius_resource.console.command.resource_tui', ResourceTuiCommand::class)
        ->args([service('sylius_resource.tui.browser')])
        ->tag('console.command');
};
