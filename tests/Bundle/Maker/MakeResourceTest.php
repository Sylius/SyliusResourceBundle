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

namespace Sylius\Bundle\ResourceBundle\Tests\Maker;

use App\BoardGameBlog\Domain\Model\BoardGame;
use App\Entity\BlogPost;
use App\Entity\Directory;
use App\Entity\GedmoBaseExample;
use App\Form\Type\BlogPostType;
use App\Kernel;
use App\Subscription\Entity\Newsletter;
use App\Subscription\Entity\Subscription;
use App\Subscription\Grid\SubscriptionGrid;
use App\Subscription\Repository\NewsletterRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Bundle\ResourceBundle\Maker\MakeResource;
use Sylius\Resource\Metadata\Registry;
use Sylius\Resource\Metadata\RegistryInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class MakeResourceTest extends KernelTestCase
{
    private const DEFAULT_GRID = ['actions' => ['create', 'update', 'delete', 'bulk_delete']];

    /** @var array<string, string> */
    private array $originalFiles = [];

    /** @var list<string> */
    private array $generatedFiles = [];

    protected function setUp(): void
    {
        self::bootKernel();

        foreach ([Newsletter::class, NewsletterRepository::class, BlogPost::class, Directory::class] as $class) {
            $path = self::getPath($class);
            $this->originalFiles[$path] = (string) file_get_contents($path);
        }

        $this->generatedFiles = [
            self::$kernel->getProjectDir() . '/src/Form/NewsletterType.php',
            self::$kernel->getProjectDir() . '/src/Grid/NewsletterGrid.php',
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->originalFiles as $path => $content) {
            file_put_contents($path, $content);
        }

        foreach ($this->generatedFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        @rmdir(self::$kernel->getProjectDir() . '/src/Grid');

        parent::tearDown();
    }

    #[Test]
    #[DataProvider('provideCommandNames')]
    public function it_turns_an_entity_into_a_resource(string $commandName): void
    {
        $tester = new CommandTester((new Application(self::$kernel))->find($commandName));
        $tester->execute(['entity' => Newsletter::class], ['interactive' => false]);

        $tester->assertCommandIsSuccessful();
        $this->assertAttribute(<<<'PHP'
            #[AsResource(
                operations: [
                    new Index(grid: Newsletter::class),
                    new Create(),
                    new Update(),
                    new Delete(),
                    new BulkDelete(),
                ],
            )]
            class Newsletter implements ResourceInterface
            PHP);
        $this->assertStringContainsString('use Sylius\Resource\Metadata\AsResource;', $this->getContent(Newsletter::class));
        $this->assertRepositoryIsUnchanged();
        $this->assertStringNotContainsString('will not be found', $tester->getDisplay());
        $this->assertStringNotContainsString('actions without operation', $tester->getDisplay());
    }

    /** @return iterable<array{string}> */
    public static function provideCommandNames(): iterable
    {
        yield ['sylius:make:resource'];
        yield ['make:resource'];
    }

    #[Test]
    public function it_does_not_implement_the_resource_interface_twice(): void
    {
        $this->createTester()->execute(['entity' => BlogPost::class], ['interactive' => false]);

        $this->assertStringContainsString('#[AsResource(', $this->getContent(BlogPost::class));
        $this->assertMatchesRegularExpression('/^class BlogPost implements ResourceInterface$/m', $this->getContent(BlogPost::class));
    }

    #[Test]
    public function it_asks_for_the_entity_and_the_operations(): void
    {
        $tester = $this->createTester();
        $tester->setInputs([Newsletter::class, 'show,create']);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $this->assertAttribute(<<<'PHP'
            #[AsResource(
                operations: [
                    new Show(),
                    new Create(),
                ],
            )]
            PHP);
        // Already a resource, mapped superclass, without identifier getter
        $this->assertStringNotContainsString(Subscription::class, $tester->getDisplay());
        $this->assertStringNotContainsString(GedmoBaseExample::class, $tester->getDisplay());
        $this->assertStringNotContainsString(BoardGame::class, $tester->getDisplay());
    }

    #[Test]
    public function it_suggests_the_operations_of_the_default_grid(): void
    {
        $tester = $this->createTester();
        $tester->setInputs(['']);
        $tester->execute(['entity' => Newsletter::class]);

        $this->assertStringContainsString('[index, create, update, delete, bulk_delete]', $tester->getDisplay());
        $this->assertAttribute(<<<'PHP'
            #[AsResource(
                operations: [
                    new Index(grid: Newsletter::class),
                    new Create(),
                    new Update(),
                    new Delete(),
                    new BulkDelete(),
                ],
            )]
            PHP);
    }

    #[Test]
    public function it_generates_a_form_and_a_grid(): void
    {
        $tester = $this->createTester();
        $tester->execute(['entity' => Newsletter::class, '--with-form' => true, '--with-grid' => true], ['interactive' => false]);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('formType: NewsletterType::class,', $this->getContent(Newsletter::class));
        $this->assertStringContainsString('new Index(grid: NewsletterGrid::class),', $this->getContent(Newsletter::class));
        $this->assertStringContainsString("->add('title')", (string) file_get_contents($this->generatedFiles[0]));
        $this->assertStringContainsString("'title'", (string) file_get_contents($this->generatedFiles[1]));
        $this->assertStringNotContainsString('default form', $tester->getDisplay());
    }

    #[Test]
    public function it_uses_an_existing_form_and_grid(): void
    {
        $tester = $this->createTester();
        $tester->execute(['entity' => Newsletter::class, '--form' => BlogPostType::class, '--grid' => SubscriptionGrid::class], ['interactive' => false]);

        $this->assertStringContainsString('formType: BlogPostType::class,', $this->getContent(Newsletter::class));
        $this->assertStringContainsString('new Index(grid: SubscriptionGrid::class),', $this->getContent(Newsletter::class));
        $this->assertStringNotContainsString('actions without operation', $tester->getDisplay());
    }

    #[Test]
    public function it_does_not_guess_that_an_existing_class_is_the_one_of_the_entity(): void
    {
        $path = self::$kernel->getProjectDir() . '/src/Form/DirectoryType.php';
        $this->generatedFiles[] = $path;
        file_put_contents($path, "<?php\n\nnamespace App\\Form;\n\nclass DirectoryType\n{\n}\n");

        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('"App\Form\DirectoryType" already exists. To use it for this resource, replace "--with-form" by "--form=\'App\Form\DirectoryType\'".');

        $this->createTester()->execute(['entity' => Directory::class, '--with-form' => true], ['interactive' => false]);
    }

    #[Test]
    public function it_prefers_an_entity_to_a_php_class_with_the_same_name(): void
    {
        $this->createTester()->execute(['entity' => 'Directory'], ['interactive' => false]);

        $this->assertStringContainsString('#[AsResource(', $this->getContent(Directory::class));
    }

    #[Test]
    public function it_rejects_an_entity_when_its_alias_is_the_one_of_another_resource(): void
    {
        $registry = new Registry();
        $registry->addFromAliasAndConfiguration('app.newsletter', ['driver' => 'doctrine/orm', 'classes' => ['model' => BlogPost::class]]);

        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('"app.newsletter" already is the one of "App\Entity\BlogPost"');

        $this->createTester(registry: $registry)->execute(['entity' => Newsletter::class], ['interactive' => false]);
    }

    #[Test]
    public function it_does_not_generate_any_file_when_a_command_is_missing(): void
    {
        $command = $this->createCommand();
        $application = new \Symfony\Component\Console\Application();
        $command->setApplication($application);
        $makeForm = (new Application(self::$kernel))->find('make:form');
        method_exists($application, 'addCommand') ? $application->addCommand($makeForm) : $application->add($makeForm);

        try {
            (new CommandTester($command))->execute(['entity' => Newsletter::class, '--with-form' => true, '--with-grid' => true], ['interactive' => false]);
            $this->fail('An exception was expected.');
        } catch (RuntimeCommandException $exception) {
            $this->assertStringContainsString('"sylius:make:grid" command is not available', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($this->generatedFiles[0]);
    }

    #[Test]
    public function it_does_not_generate_any_file_when_the_entity_cannot_be_edited(): void
    {
        file_put_contents(self::getPath(Newsletter::class), '<?php namespace App\Subscription\Entity { class Newsletter {} }');

        try {
            $this->createTester()->execute(['entity' => Newsletter::class, '--with-form' => true], ['interactive' => false]);
            $this->fail('An exception was expected.');
        } catch (RuntimeCommandException $exception) {
            $this->assertStringContainsString('without braces', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($this->generatedFiles[0]);
    }

    #[Test]
    public function it_does_not_update_the_entity_when_a_class_cannot_be_generated(): void
    {
        $command = $this->createCommand();
        $command->setApplication(new \Symfony\Component\Console\Application());

        try {
            (new CommandTester($command))->execute(['entity' => Newsletter::class, '--with-form' => true], ['interactive' => false]);
            $this->fail('An exception was expected.');
        } catch (RuntimeCommandException $exception) {
            $this->assertStringContainsString('make:form', $exception->getMessage());
        }

        $this->assertSame($this->originalFiles[self::getPath(Newsletter::class)], $this->getContent(Newsletter::class));
    }

    #[Test]
    public function it_adds_the_paginator_to_the_repository_without_the_default_grid(): void
    {
        $tester = $this->createTester(defaultGrid: null);
        $tester->execute(['entity' => Newsletter::class], ['interactive' => false]);

        $this->assertStringContainsString('new Index(),', $this->getContent(Newsletter::class));
        $this->assertStringContainsString("{\n    use CreatePaginatorTrait;\n\n", $this->getContent(NewsletterRepository::class));
    }

    #[Test]
    public function it_does_not_update_the_repository_without_index_operation(): void
    {
        $tester = $this->createTester(defaultGrid: null);
        $tester->execute(['entity' => Newsletter::class, '--operation' => ['create']], ['interactive' => false]);

        $this->assertRepositoryIsUnchanged();
    }

    /**
     * @param array<string, bool> $options
     */
    #[Test]
    #[DataProvider('provideAdminOptions')]
    public function it_configures_the_admin_ui(bool $adminUiEnabled, array $options, bool $expected): void
    {
        $tester = $this->createTester(adminUiEnabled: $adminUiEnabled);
        $tester->execute(['entity' => Newsletter::class, '--operation' => ['create']] + $options, ['interactive' => false]);

        $admin = <<<'PHP'
            #[AsResource(
                section: 'admin',
                templatesDir: '@SyliusAdminUi/crud',
                routePrefix: '/admin',
                operations: [
            PHP;

        $expected
            ? $this->assertStringContainsString($admin, $this->getContent(Newsletter::class))
            : $this->assertStringNotContainsString('admin', $this->getContent(Newsletter::class));
    }

    /** @return iterable<string, array{bool, array<string, bool>, bool}> */
    public static function provideAdminOptions(): iterable
    {
        yield 'installed' => [true, [], true];
        yield 'installed, but disabled' => [true, ['--no-admin' => true], false];
        yield 'not installed' => [false, [], false];
        yield 'not installed, but enabled' => [false, ['--admin' => true], true];
    }

    #[Test]
    public function it_warns_about_grid_actions_without_operation(): void
    {
        $tester = $this->createTester();
        $tester->execute(['entity' => Newsletter::class, '--operation' => ['index', 'create', 'update']], ['interactive' => false]);

        $this->assertStringContainsString('actions without operation: delete, bulk_delete.', $tester->getDisplay());
    }

    #[Test]
    public function it_warns_about_an_entity_outside_of_the_mapping_paths(): void
    {
        $tester = $this->createTester(mapping: ['paths' => [__DIR__]]);
        $tester->execute(['entity' => Newsletter::class], ['interactive' => false]);

        $this->assertStringContainsString('The resource will not be found', $tester->getDisplay());
    }

    #[Test]
    #[DataProvider('provideFormFieldGuessing')]
    public function it_suggests_the_form_field_guessing_when_it_is_disabled(bool $enabled): void
    {
        $tester = $this->createTester(formFieldGuessingEnabled: $enabled);
        $tester->execute(['entity' => Newsletter::class], ['interactive' => false]);

        $this->assertSame(!$enabled, str_contains($tester->getDisplay(), 'sylius_resource.default_form.field_guessing'));
    }

    /** @return iterable<array{bool}> */
    public static function provideFormFieldGuessing(): iterable
    {
        yield [true];
        yield [false];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[Test]
    #[DataProvider('provideInvalidInputs')]
    public function it_rejects_invalid_inputs(array $input, string $message): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage($message);

        $this->createTester()->execute($input, ['interactive' => false]);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function provideInvalidInputs(): iterable
    {
        yield 'no entity' => [[], 'The "entity" argument is required.'];
        yield 'unknown entity' => [['entity' => 'Unknown'], 'Create it with the "make:entity" command first.'];
        yield 'not an entity' => [['entity' => Kernel::class], 'is not a Doctrine entity.'];
        yield 'already a resource' => [['entity' => Subscription::class], 'already is a resource.'];
        yield 'no identifier getter' => [['entity' => BoardGame::class], 'must have a "getId()" method'];
        yield 'mapped superclass' => [['entity' => GedmoBaseExample::class], 'it is abstract or a mapped superclass.'];
        yield 'grid without index' => [['entity' => Newsletter::class, '--operation' => ['create'], '--with-grid' => true], 'A grid needs the "index" operation.'];
        yield 'existing grid without index' => [['entity' => Newsletter::class, '--operation' => ['create'], '--grid' => SubscriptionGrid::class], 'A grid needs the "index" operation.'];
        yield 'unknown form' => [['entity' => Newsletter::class, '--form' => 'App\Form\Unknown'], 'Class "App\Form\Unknown" not found.'];
        yield 'both form options' => [['entity' => Newsletter::class, '--form' => BlogPostType::class, '--with-form' => true], 'cannot be used together.'];
        yield 'unknown operation' => [['entity' => Newsletter::class, '--operation' => ['foo']], 'Unknown operation "foo".'];
    }

    #[Test]
    public function it_rejects_an_entity_outside_of_the_project(): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('is not part of your project.');

        $this->createTester(projectDir: __DIR__)->execute(['entity' => Newsletter::class], ['interactive' => false]);
    }

    /**
     * @param array{paths?: list<string>}|null $mapping
     * @param array{actions?: list<string>}|null $defaultGrid
     */
    private function createTester(
        ?string $projectDir = null,
        ?array $mapping = null,
        bool $adminUiEnabled = false,
        bool $formFieldGuessingEnabled = false,
        ?array $defaultGrid = self::DEFAULT_GRID,
        ?RegistryInterface $registry = null,
    ): CommandTester {
        return new CommandTester($this->createCommand($projectDir, $mapping, $adminUiEnabled, $formFieldGuessingEnabled, $defaultGrid, $registry));
    }

    /**
     * @param array{paths?: list<string>}|null $mapping
     * @param array{actions?: list<string>}|null $defaultGrid
     */
    private function createCommand(
        ?string $projectDir = null,
        ?array $mapping = null,
        bool $adminUiEnabled = false,
        bool $formFieldGuessingEnabled = false,
        ?array $defaultGrid = self::DEFAULT_GRID,
        ?RegistryInterface $registry = null,
    ): Command {
        $projectDir ??= self::$kernel->getProjectDir();
        $container = self::getContainer();

        $container->set('sylius_resource.maker.resource', new MakeResource(
            $projectDir,
            $mapping ?? ['paths' => [$projectDir . '/src']],
            $adminUiEnabled,
            $formFieldGuessingEnabled,
            $registry ?? $container->get('sylius.resource_registry'),
            $defaultGrid,
            $container->get('doctrine'),
        ));

        return (new Application(self::$kernel))->find('sylius:make:resource');
    }

    private function assertAttribute(string $expected): void
    {
        $this->assertStringContainsString("#[ORM\\Entity(repositoryClass: NewsletterRepository::class)]\n" . $expected, $this->getContent(Newsletter::class));
    }

    private function assertRepositoryIsUnchanged(): void
    {
        $this->assertSame($this->originalFiles[self::getPath(NewsletterRepository::class)], $this->getContent(NewsletterRepository::class));
    }

    private function getContent(string $class): string
    {
        return (string) file_get_contents(self::getPath($class));
    }

    /**
     * @param class-string $class
     */
    private static function getPath(string $class): string
    {
        return (string) (new \ReflectionClass($class))->getFileName();
    }
}
