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

    protected function getContainerExtensions(): array
    {
        $this->setParameter('kernel.bundles', []);

        return [
            new SyliusResourceExtension(),
        ];
    }
}
