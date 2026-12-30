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

use Sylius\Resource\Symfony\ExpressionLanguage\ArgumentParser;
use Sylius\Resource\Symfony\ExpressionLanguage\Provider\ThrowNotFoundOnNullExpressionFunctionProvider;
use Sylius\Resource\Symfony\ExpressionLanguage\RequestVariables;
use Sylius\Resource\Symfony\ExpressionLanguage\SyliusRepositoriesVariables;
use Sylius\Resource\Symfony\ExpressionLanguage\TokenVariables;
use Sylius\Resource\Symfony\ExpressionLanguage\VariablesCollection;
use Sylius\Resource\Symfony\ExpressionLanguage\VarsResolver;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->set('sylius.metadata.expression_language', ExpressionLanguage::class);

    $services->alias('sylius_resource.metadata.expression_language', 'sylius.metadata.expression_language');

    $services->set('sylius.resource_factory.expression_language', ExpressionLanguage::class);

    $services->alias('sylius_resource.factory.expression_language', 'sylius.resource_factory.expression_language');

    $services->set('sylius.repository.expression_language', ExpressionLanguage::class);

    $services->alias('sylius_resource.repository.expression_language', 'sylius.repository.expression_language');

    $services->set('sylius.routing.expression_language', ExpressionLanguage::class);

    $services->alias('sylius_resource.routing.expression_language', 'sylius.routing.expression_language');

    $services->set('sylius.expression_language.variables.token', TokenVariables::class)
        ->args([service('security.token_storage')->nullOnInvalid()])
        ->tag('sylius.metadata_variables')
        ->tag('sylius.resource_factory_variables')
        ->tag('sylius.repository_variables')
        ->tag('sylius.grid_variables');

    $services->alias('sylius_resource.expression_language.variables.token', 'sylius.expression_language.variables.token');

    $services->set('sylius.expression_language.variables.request', RequestVariables::class)
        ->args([service('request_stack')])
        ->tag('sylius.metadata_variables')
        ->tag('sylius.resource_factory_variables')
        ->tag('sylius.repository_variables')
        ->tag('sylius.routing_variables')
        ->tag('sylius.grid_variables');

    $services->alias('sylius_resource.expression_language.variables.request', 'sylius.expression_language.variables.request');

    $services->set('sylius.expression_language.variables.sylius_repositories', SyliusRepositoriesVariables::class)
        ->args([tagged_locator('sylius.repository')])
        ->tag('sylius.metadata_variables')
        ->tag('sylius.resource_factory_variables')
        ->tag('sylius.grid_variables');

    $services->alias('sylius_resource.expression_language.variables.sylius_repositories', 'sylius.expression_language.variables.sylius_repositories');

    $services->set('sylius.expression_language.variables_collection.metadata', VariablesCollection::class)
        ->args([tagged_iterator('sylius.metadata_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.metadata', 'sylius.expression_language.variables_collection.metadata');

    $services->set('sylius.expression_language.variables_collection.factory', VariablesCollection::class)
        ->args([tagged_iterator('sylius.resource_factory_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.factory', 'sylius.expression_language.variables_collection.factory');

    $services->set('sylius.expression_language.variables_collection.form', VariablesCollection::class)
        ->args([tagged_iterator('sylius.form_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.form', 'sylius.expression_language.variables_collection.form');

    $services->set('sylius.expression_language.variables_collection.repository', VariablesCollection::class)
        ->args([tagged_iterator('sylius.repository_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.repository', 'sylius.expression_language.variables_collection.repository');

    $services->set('sylius.expression_language.variables_collection.routing', VariablesCollection::class)
        ->args([tagged_iterator('sylius.routing_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.routing', 'sylius.expression_language.variables_collection.routing');

    $services->set('sylius.expression_language.variables_collection.grid', VariablesCollection::class)
        ->args([tagged_iterator('sylius.grid_variables')]);

    $services->alias('sylius_resource.expression_language.variables_collection.grid', 'sylius.expression_language.variables_collection.grid');

    $services->set('sylius.expression_language.providers.throw_not_found_on_null', ThrowNotFoundOnNullExpressionFunctionProvider::class)
        ->tag('sylius.metadata_providers')
        ->tag('sylius.resource_factory_providers')
        // See Sylius\Component\Grid\Attribute\AsExpressionFunctionProvider (sylius/grid-bundle)
        ->tag('sylius.grid.expression_function_provider');

    $services->alias('sylius_resource.expression_language.providers.throw_not_found_on_null', 'sylius.expression_language.providers.throw_not_found_on_null');

    $services->set('sylius.expression_language.vars_resolver.metadata', VarsResolver::class)
        ->args([service('sylius.expression_language.argument_parser.metadata')]);

    $services->alias('sylius_resource.expression_language.vars_resolver.metadata', 'sylius.expression_language.vars_resolver.metadata');

    $services->set('sylius.expression_language.argument_parser.metadata', ArgumentParser::class)
        ->args([
            service('sylius.metadata.expression_language'),
            service('sylius.expression_language.variables_collection.metadata'),
            tagged_iterator('sylius.metadata_providers'),
        ]);

    $services->alias('sylius_resource.expression_language.argument_parser.metadata', 'sylius.expression_language.argument_parser.metadata');

    $services->set('sylius.expression_language.argument_parser.factory', ArgumentParser::class)
        ->args([
            service('sylius.resource_factory.expression_language'),
            service('sylius.expression_language.variables_collection.factory'),
            tagged_iterator('sylius.resource_factory_providers'),
        ]);

    $services->alias('sylius_resource.expression_language.argument_parser.factory', 'sylius.expression_language.argument_parser.factory');

    $services->set('sylius.expression_language.argument_parser.form', ArgumentParser::class)
        ->args([
            service('sylius.resource_factory.expression_language'),
            service('sylius.expression_language.variables_collection.form'),
            tagged_iterator('sylius.resource_factory_providers'),
        ]);

    $services->alias('sylius_resource.expression_language.argument_parser.form', 'sylius.expression_language.argument_parser.form');

    $services->set('sylius.expression_language.argument_parser.repository', ArgumentParser::class)
        ->args([
            service('sylius.repository.expression_language'),
            service('sylius.expression_language.variables_collection.repository'),
            tagged_iterator('sylius.repository_providers'),
        ]);

    $services->alias('sylius_resource.expression_language.argument_parser.repository', 'sylius.expression_language.argument_parser.repository');

    $services->set('sylius.expression_language.argument_parser.routing', ArgumentParser::class)
        ->args([
            service('sylius.routing.expression_language'),
            service('sylius.expression_language.variables_collection.routing'),
            tagged_iterator('sylius.routing_providers'),
        ]);

    $services->alias('sylius_resource.expression_language.argument_parser.routing', 'sylius.expression_language.argument_parser.routing');
};
