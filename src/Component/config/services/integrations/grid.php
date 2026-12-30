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

use Sylius\Component\Grid\Attribute\AsExpressionVariables;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface;
use Sylius\Resource\Grid\ExpressionLanguage\GridExpressionVariables;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactory;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\Factory\GridViewFactory;
use Sylius\Resource\Grid\View\Factory\GridViewFactoryInterface;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid.contextual_view_factory', ContextualGridViewFactory::class)
        ->args([service('sylius.grid.data_provider')]);

    $services->alias('sylius_resource.grid.contextual_view_factory', 'sylius.grid.contextual_view_factory');
    $services->alias(ContextualGridViewFactoryInterface::class, 'sylius.grid.contextual_view_factory');

    $services->set('sylius.grid.view_factory.resource', GridViewFactory::class)
        ->args([service('sylius.grid.data_provider')]);

    $services->alias('sylius_resource.grid.view_factory.resource', 'sylius.grid.view_factory.resource');
    $services->alias(GridViewFactoryInterface::class, 'sylius.grid.view_factory.resource');

    if (!interface_exists(ExpressionEvaluatorInterface::class)) {
        return;
    }

    $services->set('sylius.resource.grid.expression_variables', GridExpressionVariables::class)
        ->private()
        ->args([service('sylius.expression_language.variables_collection.grid')])
        ->tag(AsExpressionVariables::SERVICE_TAG);

    $services->alias('sylius_resource.grid.expression_variables', 'sylius.resource.grid.expression_variables')
        ->private();
};
