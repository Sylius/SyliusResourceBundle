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

namespace Sylius\Bundle\ResourceBundle\Tests\DependencyInjection;

use App\Entity\Book;
use App\Entity\BookTranslation;
use App\Entity\ComicBook;
use App\Factory\BookFactory;
use App\Form\Type\BookType;
use Behat\Transliterator\Transliterator;
use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Bundle\GridBundle\SyliusGridBundle;
use Sylius\Bundle\ResourceBundle\Controller\ResourceController;
use Sylius\Bundle\ResourceBundle\DependencyInjection\SyliusResourceExtension;
use Sylius\Bundle\ResourceBundle\Doctrine\ResourceMappingDriverChain;
use Sylius\Bundle\ResourceBundle\Form\Type\DefaultResourceType;
use Sylius\Bundle\ResourceBundle\Tests\DependencyInjection\Dummy\BookWithAliasResource;
use Sylius\Bundle\ResourceBundle\Tests\DependencyInjection\Dummy\BookWithApplicationNameResource;
use Sylius\Bundle\ResourceBundle\Tests\DependencyInjection\Dummy\DummyResource;
use Sylius\Bundle\ResourceBundle\Tests\DependencyInjection\Dummy\NoDriverResource;
use Sylius\Resource\Doctrine\Common\State\PersistProcessor;
use Sylius\Resource\Doctrine\Common\State\RemoveProcessor;
use Sylius\Resource\Factory\Factory;

#[CoversClass(SyliusResourceExtension::class)]
final class SyliusResourceExtensionTest extends AbstractExtensionTestCase
{
    /** @test */
    public function it_registers_services_and_parameters_for_resources(): void
    {
        $this->load([
            'resources' => [
                'app.book' => [
                    'classes' => [
                        'model' => Book::class,
                        'form' => BookType::class,
                    ],
                    'translation' => [
                        'classes' => [
                            'model' => BookTranslation::class,
                         ],
                    ],
                ],
            ],
        ]);

        $this->assertContainerBuilderHasService('app.factory.book');
        $this->assertContainerBuilderHasService('app.repository.book');
        $this->assertContainerBuilderHasService('app.controller.book');
        $this->assertContainerBuilderHasService('app.manager.book');
        $this->assertContainerBuilderNotHasService(ResourceController::class);

        $this->assertContainerBuilderHasParameter('app.model.book.class', Book::class);
        $this->assertContainerBuilderHasParameter('app.model.book_translation.class', BookTranslation::class);

        $this->assertContainerBuilderHasParameter('app.form.book.class', BookType::class);
    }

    /** @test */
    public function it_aliases_authorization_checker_with_the_one_given_in_configuration(): void
    {
        $this->load([
            'authorization_checker' => 'custom_service',
        ]);

        $this->assertContainerBuilderHasAlias('sylius.resource_controller.authorization_checker', 'custom_service');
    }

    /** @test */
    public function it_registers_default_translation_parameters(): void
    {
        $this->load([
            'translation' => [
                'locale_provider' => 'test.custom_locale_provider',
            ],
         ]);

        $this->assertContainerBuilderHasAlias('sylius.translation_locale_provider', 'test.custom_locale_provider');
    }

    /** @test */
    public function it_does_not_break_when_aliasing_two_resources_use_same_factory_class(): void
    {
        $this->load([
            'resources' => [
                'app.book' => [
                    'classes' => [
                        'model' => Book::class,
                        'factory' => BookFactory::class,
                    ],
                ],
                'app.comic_book' => [
                    'classes' => [
                        'model' => ComicBook::class,
                        'factory' => BookFactory::class,
                    ],
                ],
            ],
        ]);
        $this->assertContainerBuilderHasService('app.factory.book');
        $this->assertContainerBuilderHasService('app.factory.comic_book');

        $this->assertContainerBuilderHasAlias(sprintf('%s $bookFactory', BookFactory::class), 'app.factory.book');
        $this->assertContainerBuilderHasAlias(sprintf('%s $comicBookFactory', BookFactory::class), 'app.factory.comic_book');
    }

    /** @test */
    public function it_registers_parameter_for_paths(): void
    {
        $this->load([
            'mapping' => [
                'paths' => [
                    __DIR__ . '/Dummy',
                ],
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius.resource.mapping', [
            'imports' => [],
            'paths' => [
                __DIR__ . '/Dummy',
            ],
        ]);
    }

    /** @test */
    public function it_auto_registers_resources(): void
    {
        $this->load([
            'mapping' => [
                'paths' => [
                    __DIR__ . '/Dummy',
                ],
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius.resources', [
            'app.book' => [
                'classes' => [
                    'model' => BookWithAliasResource::class,
                    'controller' => ResourceController::class,
                    'factory' => Factory::class,
                    'form' => DefaultResourceType::class,
                ],
                'driver' => 'doctrine/orm',
            ],
            'my_app.book_with_application_name' => [
                'classes' => [
                    'model' => BookWithApplicationNameResource::class,
                    'controller' => ResourceController::class,
                    'factory' => Factory::class,
                    'form' => DefaultResourceType::class,
                ],
                'driver' => 'doctrine/orm',
            ],
            'app.dummy' => [
                'classes' => [
                    'model' => DummyResource::class,
                    'controller' => ResourceController::class,
                    'factory' => Factory::class,
                    'form' => DefaultResourceType::class,
                ],
                'driver' => 'doctrine/orm',
            ],
            'app.no_driver' => [
                'classes' => [
                    'model' => NoDriverResource::class,
                    'controller' => ResourceController::class,
                    'factory' => Factory::class,
                    'form' => DefaultResourceType::class,
                ],
                'driver' => false,
            ],
        ]);
    }

    /** @test */
    public function it_registers_doctrine_related_services_when_doctrine_is_available(): void
    {
        $this->load();

        $this->assertContainerBuilderHasService(ResourceMappingDriverChain::class);
        $this->assertContainerBuilderHasService(PersistProcessor::class);
        $this->assertContainerBuilderHasService(RemoveProcessor::class);
    }

    public function testItRegistersMetadataConfigurationWithADirectoryAsImportPath(): void
    {
        $this->load([
            'mapping' => [
                'imports' => [
                    __DIR__ . '/php',
                ],
            ],
        ]);

        $emptyPhpFile = realpath(__DIR__ . '/php/empty_file.php');
        $this->assertContainerBuilderHasService('sylius.metadata.resource_extractor.php_file');
        $this->assertSame([$emptyPhpFile], $this->container->getDefinition('sylius.metadata.resource_extractor.php_file')->getArgument(0));
    }

    public function testItRegistersMetadataConfigurationWithAFileAsImportPath(): void
    {
        $this->load([
            'mapping' => [
                'imports' => [
                    __DIR__ . '/php/empty_file.php',
                ],
            ],
        ]);

        $emptyPhpFile = realpath(__DIR__ . '/php/empty_file.php');
        $this->assertContainerBuilderHasService('sylius.metadata.resource_extractor.php_file');
        $this->assertSame([$emptyPhpFile], $this->container->getDefinition('sylius.metadata.resource_extractor.php_file')->getArgument(0));
    }

    public function testItRegistersRoutingPathBcLayerAutomatically(): void
    {
        $this->load();

        if (class_exists(Transliterator::class)) {
            $this->assertTrue($this->container->getParameter('sylius.routing_path_bc_layer'));

            return;
        }

        $this->assertFalse($this->container->getParameter('sylius.routing_path_bc_layer'));
    }

    public function testRoutingPathBcLayerCanBeEnabled(): void
    {
        if (!class_exists(Transliterator::class)) {
            $this->markTestSkipped('This test requires Transliterator.');
        }

        $this->load([
            'routing_path_bc_layer' => true,
        ]);

        $this->assertTrue($this->container->getParameter('sylius.routing_path_bc_layer'));
    }

    public function testRoutingPathBcLayerCanBeDisabled(): void
    {
        $this->load([
            'routing_path_bc_layer' => false,
        ]);

        $this->assertFalse($this->container->getParameter('sylius.routing_path_bc_layer'));
    }

    public function testItRegistersDashPathSegmentNameGeneratorByDefault(): void
    {
        $this->load();

        $this->assertSame('sylius.metadata.path_segment_name_generator.dash', $this->container->getAlias('sylius.path_segment_name_generator')->__toString());
    }

    public function testItRegistersCustomPathSegmentNameGenerator(): void
    {
        $this->load([
            'path_segment_name_generator' => 'sylius.metadata.path_segment_name_generator.underscore',
        ]);

        $this->assertSame('sylius.metadata.path_segment_name_generator.underscore', $this->container->getAlias('sylius.path_segment_name_generator')->__toString());
    }

    /** @test */
    public function it_keeps_the_doctrine_orm_default_form_builder_by_default(): void
    {
        $this->load(['drivers' => ['doctrine/orm']]);

        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius.form_builder.default', 'sylius.default_resource_form.builder', ['type' => 'doctrine/orm']);
        $this->assertFalse($this->container->getDefinition('sylius_resource.form_builder.field_guessing')->hasTag('sylius.default_resource_form.builder'));
        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius_resource.doctrine.orm.field_guesser', 'sylius_resource.field_guesser', ['priority' => -100]);
    }

    /** @test */
    public function it_uses_the_field_guessing_default_form_builder_when_enabled(): void
    {
        $this->load([
            'drivers' => ['doctrine/orm'],
            'default_form' => ['field_guessing' => true],
        ]);

        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius_resource.form_builder.field_guessing', 'sylius.default_resource_form.builder', ['type' => 'doctrine/orm']);
        $this->assertFalse($this->container->getDefinition('sylius.form_builder.default')->hasTag('sylius.default_resource_form.builder'));
    }

    #[Test]
    public function it_registers_the_resource_maker_when_the_maker_bundle_is_enabled(): void
    {
        $this->setParameter('kernel.bundles', ['MakerBundle' => MakerBundle::class, 'SyliusGridBundle' => SyliusGridBundle::class, 'SyliusAdminUiBundle' => 'Sylius\\AdminUi\\Symfony\\SyliusAdminUiBundle']);

        $this->load(['default_form' => ['field_guessing' => true]]);

        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius_resource.maker.resource', 'maker.command');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_resource.maker.resource', '$adminUiEnabled', true);
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_resource.maker.resource', '$formFieldGuessingEnabled', true);
        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_resource.maker.resource', '$defaultGrid', '%sylius_grid.default_grid%');
        $this->assertContainerBuilderNotHasService('sylius_resource.console.command.stub_make_resource');
    }

    #[Test]
    public function it_registers_the_resource_maker_without_the_optional_bundles(): void
    {
        $this->setParameter('kernel.bundles', ['MakerBundle' => MakerBundle::class]);

        $this->load();

        $this->assertContainerBuilderHasServiceDefinitionWithArgument('sylius_resource.maker.resource', '$adminUiEnabled', false);
        $this->assertArrayNotHasKey('$defaultGrid', $this->container->getDefinition('sylius_resource.maker.resource')->getArguments());
    }

    #[Test]
    public function it_registers_a_stub_command_when_the_maker_bundle_is_not_enabled(): void
    {
        $this->load();

        $this->assertContainerBuilderHasServiceDefinitionWithTag('sylius_resource.console.command.stub_make_resource', 'console.command');
        $this->assertContainerBuilderNotHasService('sylius_resource.maker.resource');
    }

    #[Test]
    #[DataProvider('provideSyliusResourceServiceIds')]
    public function it_aliases_sylius_resource_service_ids_to_the_current_ones(string $newId, string $currentId): void
    {
        $this->setParameter('kernel.bundles', ['SyliusGridBundle' => SyliusGridBundle::class]);

        $this->load([
            'drivers' => ['doctrine/orm'],
            'translation' => ['enabled' => true],
        ]);

        $this->assertContainerBuilderHasAlias($newId, $currentId);
    }

    /** @return iterable<array{string, string}> */
    public static function provideSyliusResourceServiceIds(): iterable
    {
        yield ['sylius_resource.cache.metadata.resource_class_list', 'sylius.cache.metadata.resource_class_list'];
        yield ['sylius_resource.cache.metadata.resource_collection', 'sylius.cache.metadata.resource_collection'];
        yield ['sylius_resource.console.command.resource_debug', 'sylius.console.command.resource_debug'];
        yield ['sylius_resource.context.initiator.legacy_request_context', 'sylius.context.initiator.legacy_request_context'];
        yield ['sylius_resource.context.initiator.request_context', 'sylius.context.initiator.request_context'];
        yield ['sylius_resource.controller.authorization_checker', 'sylius.resource_controller.authorization_checker'];
        yield ['sylius_resource.controller.authorization_checker.disabled', 'sylius.resource_controller.authorization_checker.disabled'];
        yield ['sylius_resource.controller.event_dispatcher', 'sylius.resource_controller.event_dispatcher'];
        yield ['sylius_resource.controller.flash_helper', 'sylius.resource_controller.flash_helper'];
        yield ['sylius_resource.controller.form_factory', 'sylius.resource_controller.form_factory'];
        yield ['sylius_resource.controller.new_resource_factory', 'sylius.resource_controller.new_resource_factory'];
        yield ['sylius_resource.controller.pagerfanta_representation_factory', 'sylius.resource_controller.pagerfanta_representation_factory'];
        yield ['sylius_resource.controller.parameters_parser', 'sylius.resource_controller.parameters_parser'];
        yield ['sylius_resource.controller.redirect_handler', 'sylius.resource_controller.redirect_handler'];
        yield ['sylius_resource.controller.request_configuration_factory', 'sylius.resource_controller.request_configuration_factory'];
        yield ['sylius_resource.controller.resource_delete_handler', 'sylius.resource_controller.resource_delete_handler'];
        yield ['sylius_resource.controller.resource_update_handler', 'sylius.resource_controller.resource_update_handler'];
        yield ['sylius_resource.controller.resources_collection_provider', 'sylius.resource_controller.resources_collection_provider'];
        yield ['sylius_resource.controller.resources_resolver', 'sylius.resource_controller.resources_resolver'];
        yield ['sylius_resource.controller.resources_resolver.grid_aware', 'sylius.resource_controller.resources_resolver.grid_aware'];
        yield ['sylius_resource.controller.single_resource_provider', 'sylius.resource_controller.single_resource_provider'];
        yield ['sylius_resource.controller.view_handler', 'sylius.resource_controller.view_handler'];
        yield ['sylius_resource.custom_bulk_action_grid_renderer.twig', 'sylius.custom_bulk_action_grid_renderer.twig'];
        yield ['sylius_resource.custom_grid_renderer.twig', 'sylius.custom_grid_renderer.twig'];
        yield ['sylius_resource.dispatcher.operation', 'sylius.dispatcher.operation'];
        yield ['sylius_resource.doctrine.orm.container_repository_factory', 'sylius.doctrine.orm.container_repository_factory'];
        yield ['sylius_resource.event_handler.operation', 'sylius.event_handler.operation'];
        yield ['sylius_resource.event_subscriber.orm_mapped_super_class', 'sylius.event_subscriber.orm_mapped_super_class'];
        yield ['sylius_resource.event_subscriber.orm_repository_class', 'sylius.event_subscriber.orm_repository_class'];
        yield ['sylius_resource.expression_language', 'sylius.expression_language'];
        yield ['sylius_resource.expression_language.argument_parser.factory', 'sylius.expression_language.argument_parser.factory'];
        yield ['sylius_resource.expression_language.argument_parser.form', 'sylius.expression_language.argument_parser.form'];
        yield ['sylius_resource.expression_language.argument_parser.metadata', 'sylius.expression_language.argument_parser.metadata'];
        yield ['sylius_resource.expression_language.argument_parser.repository', 'sylius.expression_language.argument_parser.repository'];
        yield ['sylius_resource.expression_language.argument_parser.routing', 'sylius.expression_language.argument_parser.routing'];
        yield ['sylius_resource.expression_language.providers.throw_not_found_on_null', 'sylius.expression_language.providers.throw_not_found_on_null'];
        yield ['sylius_resource.expression_language.variables.request', 'sylius.expression_language.variables.request'];
        yield ['sylius_resource.expression_language.variables.sylius_repositories', 'sylius.expression_language.variables.sylius_repositories'];
        yield ['sylius_resource.expression_language.variables.token', 'sylius.expression_language.variables.token'];
        yield ['sylius_resource.expression_language.variables_collection.factory', 'sylius.expression_language.variables_collection.factory'];
        yield ['sylius_resource.expression_language.variables_collection.form', 'sylius.expression_language.variables_collection.form'];
        yield ['sylius_resource.expression_language.variables_collection.grid', 'sylius.expression_language.variables_collection.grid'];
        yield ['sylius_resource.expression_language.variables_collection.metadata', 'sylius.expression_language.variables_collection.metadata'];
        yield ['sylius_resource.expression_language.variables_collection.repository', 'sylius.expression_language.variables_collection.repository'];
        yield ['sylius_resource.expression_language.variables_collection.routing', 'sylius.expression_language.variables_collection.routing'];
        yield ['sylius_resource.expression_language.vars_resolver.metadata', 'sylius.expression_language.vars_resolver.metadata'];
        yield ['sylius_resource.factory.expression_language', 'sylius.resource_factory.expression_language'];
        yield ['sylius_resource.form.extension.type.collection', 'sylius.form.extension.type.collection'];
        yield ['sylius_resource.form.factory', 'sylius.form.factory'];
        yield ['sylius_resource.form.type.default', 'sylius.form.type.default'];
        yield ['sylius_resource.form.type.resource_autocomplete_choice', 'sylius.form.type.resource_autocomplete_choice'];
        yield ['sylius_resource.form.type.resource_translations', 'sylius.form.type.resource_translations'];
        yield ['sylius_resource.form.type_extension.form.request_handler', 'sylius.form.type_extension.form.request_handler'];
        yield ['sylius_resource.form_builder.default', 'sylius.form_builder.default'];
        yield ['sylius_resource.grid.contextual_view_factory', 'sylius.grid.contextual_view_factory'];
        yield ['sylius_resource.grid.contextual_view_factory.legacy', 'sylius.grid.contextual_view_factory.legacy'];
        yield ['sylius_resource.grid.expression_variables', 'sylius.resource.grid.expression_variables'];
        yield ['sylius_resource.grid.legacy_expression_parser', 'sylius.resource.grid.legacy_expression_parser'];
        yield ['sylius_resource.grid.resource_view_factory', 'sylius.grid.resource_view_factory'];
        yield ['sylius_resource.grid.view_factory.legacy', 'sylius.grid.view_factory.legacy'];
        yield ['sylius_resource.grid.view_factory.resource', 'sylius.grid.view_factory.resource'];
        yield ['sylius_resource.grid_options_parser', 'sylius.grid_options_parser'];
        yield ['sylius_resource.headers_initiator.api', 'sylius.headers_initiator.api'];
        yield ['sylius_resource.helper.flash', 'sylius.helper.flash'];
        yield ['sylius_resource.listener.add_format', 'sylius.listener.add_format'];
        yield ['sylius_resource.listener.exception.validation', 'sylius.listener.exception.validation'];
        yield ['sylius_resource.main_controller', 'sylius.main_controller'];
        yield ['sylius_resource.metadata.expression_language', 'sylius.metadata.expression_language'];
        yield ['sylius_resource.metadata.inflector', 'sylius.metadata.inflector'];
        yield ['sylius_resource.metadata.mutator_collection.operation', 'sylius.metadata.mutator_collection.operation'];
        yield ['sylius_resource.metadata.mutator_collection.resource', 'sylius.metadata.mutator_collection.resource'];
        yield ['sylius_resource.metadata.path_segment_name_generator.dash', 'sylius.metadata.path_segment_name_generator.dash'];
        yield ['sylius_resource.metadata.path_segment_name_generator.underscore', 'sylius.metadata.path_segment_name_generator.underscore'];
        yield ['sylius_resource.metadata.resource.metadata_collection_factory.mutator', 'sylius.metadata.resource.metadata_collection_factory.mutator'];
        yield ['sylius_resource.metadata.resource_class_list.cached', 'sylius.metadata.resource_class_list.cached'];
        yield ['sylius_resource.metadata.resource_class_list.factory', 'sylius.metadata.resource_class_list.factory'];
        yield ['sylius_resource.metadata.resource_class_list.factory.attributes', 'sylius.metadata.resource_class_list.factory.attributes'];
        yield ['sylius_resource.metadata.resource_class_list.factory.php_file', 'sylius.metadata.resource_class_list.factory.php_file'];
        yield ['sylius_resource.metadata.resource_extractor.php_file', 'sylius.metadata.resource_extractor.php_file'];
        yield ['sylius_resource.metadata_collection.factory', 'sylius.resource_metadata_collection.factory'];
        yield ['sylius_resource.metadata_collection.factory.attributes', 'sylius.resource_metadata_collection.factory.attributes'];
        yield ['sylius_resource.metadata_collection.factory.cached', 'sylius.resource_metadata_collection.factory.cached'];
        yield ['sylius_resource.metadata_collection.factory.doctrine', 'sylius.resource_metadata_collection.factory.doctrine'];
        yield ['sylius_resource.metadata_collection.factory.event_short_name', 'sylius.resource_metadata_collection.factory.event_short_name'];
        yield ['sylius_resource.metadata_collection.factory.php_file', 'sylius.resource_metadata_collection.factory.php_file'];
        yield ['sylius_resource.metadata_collection.factory.plural_name', 'sylius.resource_metadata_collection.factory.plural_name'];
        yield ['sylius_resource.metadata_collection.factory.provider', 'sylius.resource_metadata_collection.factory.provider'];
        yield ['sylius_resource.metadata_collection.factory.redirect', 'sylius.resource_metadata_collection.factory.redirect'];
        yield ['sylius_resource.metadata_collection.factory.resource_factory', 'sylius.resource_metadata_collection.factory.resource_factory'];
        yield ['sylius_resource.metadata_collection.factory.state_machine', 'sylius.resource_metadata_collection.factory.state_machine'];
        yield ['sylius_resource.metadata_collection.factory.templates_dir', 'sylius.resource_metadata_collection.factory.templates_dir'];
        yield ['sylius_resource.metadata_collection.factory.vars', 'sylius.resource_metadata_collection.factory.vars'];
        yield ['sylius_resource.metadata_operation.initiator.http_operation', 'sylius.resource_metadata_operation.initiator.http_operation'];
        yield ['sylius_resource.negotiator', 'sylius.negotiator'];
        yield ['sylius_resource.path_segment_name_generator', 'sylius.path_segment_name_generator'];
        yield ['sylius_resource.random_generator', 'sylius.random_generator'];
        yield ['sylius_resource.registry', 'sylius.resource_registry'];
        yield ['sylius_resource.registry.form_builder', 'sylius.registry.form_builder'];
        yield ['sylius_resource.registry.resource_repository', 'sylius.registry.resource_repository'];
        yield ['sylius_resource.repository.expression_language', 'sylius.repository.expression_language'];
        yield ['sylius_resource.repository_argument_resolver.request', 'sylius.repository_argument_resolver.request'];
        yield ['sylius_resource.routing.expression_language', 'sylius.routing.expression_language'];
        yield ['sylius_resource.routing.factory.operation_route', 'sylius.routing.factory.operation_route'];
        yield ['sylius_resource.routing.factory.operation_route_name_factory', 'sylius.routing.factory.operation_route_name_factory'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory', 'sylius.routing.factory.operation_route_path_factory'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.bulk_operation', 'sylius.routing.factory.operation_route_path_factory.bulk_operation'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.collection', 'sylius.routing.factory.operation_route_path_factory.collection'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.create', 'sylius.routing.factory.operation_route_path_factory.create'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.default', 'sylius.routing.factory.operation_route_path_factory.default'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.delete', 'sylius.routing.factory.operation_route_path_factory.delete'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.show', 'sylius.routing.factory.operation_route_path_factory.show'];
        yield ['sylius_resource.routing.factory.operation_route_path_factory.update', 'sylius.routing.factory.operation_route_path_factory.update'];
        yield ['sylius_resource.routing.factory.route_attributes', 'sylius.routing.factory.route_attributes'];
        yield ['sylius_resource.routing.loader.crud_routes_attributes', 'sylius.routing.loader.crud_routes_attributes'];
        yield ['sylius_resource.routing.redirect_handler', 'sylius.routing.redirect_handler'];
        yield ['sylius_resource.routing.resource.route_collection_factory', 'sylius.routing.resource.route_collection_factory'];
        yield ['sylius_resource.security.operation_access_checker', 'sylius.security.operation_access_checker'];
        yield ['sylius_resource.state_factory', 'sylius.state_factory'];
        yield ['sylius_resource.state_machine.operation', 'sylius.state_machine.operation'];
        yield ['sylius_resource.state_machine.operation.default', 'sylius.state_machine.operation.default'];
        yield ['sylius_resource.state_machine.operation.symfony', 'sylius.state_machine.operation.symfony'];
        yield ['sylius_resource.state_machine.operation.winzou', 'sylius.state_machine.operation.winzou'];
        yield ['sylius_resource.state_processor.bulk_aware', 'sylius.state_processor.bulk_aware'];
        yield ['sylius_resource.state_processor.dispatch_post_write_event', 'sylius.state_processor.dispatch_post_write_event'];
        yield ['sylius_resource.state_processor.dispatch_pre_write_event', 'sylius.state_processor.dispatch_pre_write_event'];
        yield ['sylius_resource.state_processor.flash', 'sylius.state_processor.flash'];
        yield ['sylius_resource.state_processor.locator', 'sylius.state_processor.locator'];
        yield ['sylius_resource.state_processor.main', 'sylius.state_processor.main'];
        yield ['sylius_resource.state_processor.respond', 'sylius.state_processor.respond'];
        yield ['sylius_resource.state_processor.serialize', 'sylius.state_processor.serialize'];
        yield ['sylius_resource.state_processor.write', 'sylius.state_processor.write'];
        yield ['sylius_resource.state_provider.deserialize', 'sylius.state_provider.deserialize'];
        yield ['sylius_resource.state_provider.dispatch_post_read_event', 'sylius.state_provider.dispatch_post_read_event'];
        yield ['sylius_resource.state_provider.factory', 'sylius.state_provider.factory'];
        yield ['sylius_resource.state_provider.form', 'sylius.state_provider.form'];
        yield ['sylius_resource.state_provider.locator', 'sylius.state_provider.locator'];
        yield ['sylius_resource.state_provider.main', 'sylius.state_provider.main'];
        yield ['sylius_resource.state_provider.read', 'sylius.state_provider.read'];
        yield ['sylius_resource.state_provider.security', 'sylius.state_provider.security'];
        yield ['sylius_resource.state_provider.validate', 'sylius.state_provider.validate'];
        yield ['sylius_resource.state_responder', 'sylius.state_responder'];
        yield ['sylius_resource.state_responder.api', 'sylius.state_responder.api'];
        yield ['sylius_resource.state_responder.html', 'sylius.state_responder.html'];
        yield ['sylius_resource.storage.cookie', 'sylius.storage.cookie'];
        yield ['sylius_resource.storage.session', 'sylius.storage.session'];
        yield ['sylius_resource.symfony.routing.loader.resource', 'sylius.symfony.routing.loader.resource'];
        yield ['sylius_resource.translatable_entity_locale_assigner', 'sylius.translatable_entity_locale_assigner'];
        yield ['sylius_resource.translation.translatable_listener.doctrine.orm', 'sylius.translation.translatable_listener.doctrine.orm'];
        yield ['sylius_resource.translation_locale_provider', 'sylius.translation_locale_provider'];
        yield ['sylius_resource.translation_locale_provider.immutable', 'sylius.translation_locale_provider.immutable'];
        yield ['sylius_resource.twig.context.factory', 'sylius.twig.context.factory'];
        yield ['sylius_resource.twig.context.factory.default', 'sylius.twig.context.factory.default'];
        yield ['sylius_resource.twig.context.factory.legacy', 'sylius.twig.context.factory.legacy'];
        yield ['sylius_resource.twig.context.factory.request', 'sylius.twig.context.factory.request'];
    }

    protected function getContainerExtensions(): array
    {
        $this->setParameter('kernel.bundles', []);

        return [
            new SyliusResourceExtension(),
        ];
    }
}
