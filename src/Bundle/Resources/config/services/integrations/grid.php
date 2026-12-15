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

use Sylius\Bundle\ResourceBundle\Controller\ResourcesResolverInterface;
use Sylius\Bundle\ResourceBundle\Grid\Controller\ResourcesResolver;
use Sylius\Bundle\ResourceBundle\Grid\ExpressionLanguage\GridExpressionVariables;
use Sylius\Bundle\ResourceBundle\Grid\Parser\LegacyGridExpressionParser;
use Sylius\Bundle\ResourceBundle\Grid\Parser\OptionsParser;
use Sylius\Bundle\ResourceBundle\Grid\Parser\OptionsParserInterface;
use Sylius\Bundle\ResourceBundle\Grid\Renderer\TwigBulkActionGridRenderer;
use Sylius\Bundle\ResourceBundle\Grid\Renderer\TwigBulkActionGridRenderer as TwigBulkActionGridRendererInterface;
use Sylius\Bundle\ResourceBundle\Grid\Renderer\TwigGridRenderer;
use Sylius\Bundle\ResourceBundle\Grid\Renderer\TwigGridRenderer as TwigGridRendererInterface;
use Sylius\Bundle\ResourceBundle\Grid\View\LegacyContextualGridViewFactory;
use Sylius\Bundle\ResourceBundle\Grid\View\LegacyGridViewFactory;
use Sylius\Bundle\ResourceBundle\Grid\View\ResourceGridViewFactory;
use Sylius\Bundle\ResourceBundle\Grid\View\ResourceGridViewFactoryInterface;
use Sylius\Component\Grid\Attribute\AsExpressionVariables;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactory;
use Sylius\Resource\Grid\View\Factory\ContextualGridViewFactoryInterface;
use Sylius\Resource\Grid\View\Factory\GridViewFactory;
use Sylius\Resource\Grid\View\Factory\GridViewFactoryInterface;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid.resource_view_factory', ResourceGridViewFactory::class)
        ->args([
            service('sylius.grid.data_provider'),
            service('sylius.resource_controller.parameters_parser'),
            service('sylius.resource.grid.legacy_expression_parser')->nullOnInvalid(),
        ]);

    $services->alias('sylius_resource.grid.resource_view_factory', 'sylius.grid.resource_view_factory');
    $services->alias(ResourceGridViewFactoryInterface::class, 'sylius.grid.resource_view_factory');

    $services->set('sylius.grid.contextual_view_factory', ContextualGridViewFactory::class)
        ->args([service('sylius.grid.data_provider')]);

    $services->alias('sylius_resource.grid.contextual_view_factory', 'sylius.grid.contextual_view_factory');
    $services->alias(ContextualGridViewFactoryInterface::class, 'sylius.grid.contextual_view_factory');

    $services->set('sylius.grid.contextual_view_factory.legacy', LegacyContextualGridViewFactory::class)
        ->private()
        ->decorate('sylius.grid.contextual_view_factory')
        ->args([
            service('.inner'),
            service('sylius.resource_controller.parameters_parser'),
            service('sylius.resource.grid.legacy_expression_parser')->nullOnInvalid(),
        ]);

    $services->alias('sylius_resource.grid.contextual_view_factory.legacy', 'sylius.grid.contextual_view_factory.legacy')
        ->private();

    $services->set('sylius.resource_controller.resources_resolver.grid_aware', ResourcesResolver::class)
        ->decorate('sylius.resource_controller.resources_resolver', null, 256)
        ->args([
            service('sylius.resource_controller.resources_resolver.grid_aware.inner'),
            service('sylius.grid.provider'),
            service('sylius.grid.resource_view_factory'),
        ]);

    $services->alias('sylius_resource.controller.resources_resolver.grid_aware', 'sylius.resource_controller.resources_resolver.grid_aware');
    $services->alias(ResourcesResolverInterface::class, 'sylius.resource_controller.resources_resolver.grid_aware');

    $services->set('sylius.custom_grid_renderer.twig', TwigGridRenderer::class)
        ->decorate('sylius.grid.renderer.twig', null, 256)
        ->args([
            service('sylius.custom_grid_renderer.twig.inner'),
            service('twig'),
            service('sylius.grid_options_parser'),
            '%sylius.grid.templates.action%',
            service('sylius.resource.grid.legacy_expression_parser')->nullOnInvalid(),
            service('sylius_grid.theme_engine')->nullOnInvalid(),
        ]);

    $services->alias('sylius_resource.custom_grid_renderer.twig', 'sylius.custom_grid_renderer.twig');
    $services->alias(TwigGridRendererInterface::class, 'sylius.custom_grid_renderer.twig');

    $services->set('sylius.custom_bulk_action_grid_renderer.twig', TwigBulkActionGridRenderer::class)
        ->decorate('sylius.grid.bulk_action_renderer.twig', null, 256)
        ->args([
            service('twig'),
            service('sylius.grid_options_parser'),
            '%sylius.grid.templates.bulk_action%',
            service('sylius.resource.grid.legacy_expression_parser')->nullOnInvalid(),
            service('sylius_grid.theme_engine')->nullOnInvalid(),
        ]);

    $services->alias('sylius_resource.custom_bulk_action_grid_renderer.twig', 'sylius.custom_bulk_action_grid_renderer.twig');
    $services->alias(TwigBulkActionGridRendererInterface::class, 'sylius.custom_bulk_action_grid_renderer.twig');

    $services->set('sylius.grid_options_parser', OptionsParser::class)
        ->private()
        ->args([
            service('service_container'),
            service('sylius.expression_language'),
            service('property_accessor'),
        ]);

    $services->alias('sylius_resource.grid_options_parser', 'sylius.grid_options_parser')
        ->private();
    $services->alias(OptionsParserInterface::class, 'sylius.grid_options_parser')
        ->private();

    $services->set('sylius.grid.view_factory.legacy', LegacyGridViewFactory::class)
        ->private()
        ->decorate('sylius.grid.view_factory.resource')
        ->args([
            service('sylius.grid.resource_view_factory'),
            service('.inner'),
        ]);

    $services->alias('sylius_resource.grid.view_factory.legacy', 'sylius.grid.view_factory.legacy')
        ->private();

    $services->set('sylius.grid.view_factory.resource', GridViewFactory::class)
        ->args([service('sylius.grid.data_provider')]);

    $services->alias('sylius_resource.grid.view_factory.resource', 'sylius.grid.view_factory.resource');
    $services->alias(GridViewFactoryInterface::class, 'sylius.grid.view_factory.resource');

    if (!interface_exists(ExpressionEvaluatorInterface::class)) {
        return;
    }

    // Requires the grid expressions of sylius/grid-bundle (Sylius/SyliusGridBundle#512)
    $services->set('sylius.resource.grid.legacy_expression_parser', LegacyGridExpressionParser::class)
        ->private()
        ->args([service('sylius.grid.expression_evaluator')]);

    $services->alias('sylius_resource.grid.legacy_expression_parser', 'sylius.resource.grid.legacy_expression_parser')
        ->private();

    $services->set('sylius.resource.grid.expression_variables', GridExpressionVariables::class)
        ->private()
        ->args([service('sylius.expression_language.variables_collection.grid')])
        ->tag(AsExpressionVariables::SERVICE_TAG);

    $services->alias('sylius_resource.grid.expression_variables', 'sylius.resource.grid.expression_variables')
        ->private();
};
