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

namespace Sylius\Bundle\ResourceBundle\Maker;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\CreatePaginatorTrait;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\BulkDelete;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\RegistryInterface;
use Sylius\Resource\Metadata\Show;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Symfony\Maker\ClassSourceEditor;
use Symfony\Bundle\MakerBundle\ApplicationAwareMakerInterface;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Filesystem\Path;
use function Symfony\Component\String\u;

final class MakeResource extends AbstractMaker implements ApplicationAwareMakerInterface
{
    private const OPERATIONS = [
        'index' => Index::class,
        'show' => Show::class,
        'create' => Create::class,
        'update' => Update::class,
        'delete' => Delete::class,
        'bulk_delete' => BulkDelete::class,
    ];

    /** The operations needed by the actions of the generated grids */
    private const DEFAULT_OPERATIONS = ['index', 'create', 'update', 'delete', 'bulk_delete'];

    private ?Application $application = null;

    /**
     * @param array{paths?: list<string>} $mapping
     * @param array{actions?: list<string>}|null $defaultGrid null when the default grid is not available
     */
    public function __construct(
        private readonly string $projectDir,
        private readonly array $mapping,
        private readonly bool $adminUiEnabled,
        private readonly bool $formFieldGuessingEnabled,
        private readonly RegistryInterface $resourceRegistry,
        private readonly ?array $defaultGrid = null,
        private readonly ?ManagerRegistry $managerRegistry = null,
    ) {
    }

    public static function getCommandName(): string
    {
        // The name after the pipe is an alias
        return 'sylius:make:resource|make:resource';
    }

    public static function getCommandDescription(): string
    {
        return 'Turns a Doctrine entity into a Sylius resource';
    }

    public function setApplication(Application $application): void
    {
        $this->application = $application;
    }

    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command
            ->setDescription(self::getCommandDescription())
            ->addArgument('entity', InputArgument::OPTIONAL, 'Entity class to turn into a resource')
            ->addOption('operation', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, sprintf('Operations of the resource (%s)', implode(', ', array_keys(self::OPERATIONS))))
            ->addOption('with-form', null, InputOption::VALUE_NONE, 'Generate a form type for the resource')
            ->addOption('form', null, InputOption::VALUE_REQUIRED, 'Existing form type class to use')
            ->addOption('with-grid', null, InputOption::VALUE_NONE, 'Generate a grid for the resource')
            ->addOption('grid', null, InputOption::VALUE_REQUIRED, 'Existing grid class to use')
            ->addOption('admin', null, InputOption::VALUE_NEGATABLE, 'Configure the resource for the Sylius admin UI (default: when it is installed)')
        ;

        $inputConfig->setArgumentAsNonInteractive('entity');
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if (null === $input->getArgument('entity')) {
            $entities = $this->getEntities();

            if ([] === $entities) {
                throw new RuntimeCommandException('No entity to turn into a resource was found. Create one with the "make:entity" command first.');
            }

            $input->setArgument('entity', $io->choice('Entity class to turn into a resource', $entities));
        }

        if ([] === $input->getOption('operation')) {
            $operations = array_keys(self::OPERATIONS);
            // The default value of a multiple choice question is made of keys
            $default = implode(',', array_keys(array_intersect($operations, self::DEFAULT_OPERATIONS)));

            $question = new ChoiceQuestion('Operations of the resource (comma-separated)', $operations, $default);
            $question->setMultiselect(true);

            $input->setOption('operation', $io->askQuestion($question));
        }
    }

    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $entity = $this->getEntity($input, $generator);
        $operations = $this->getOperations($input);

        $hasIndex = in_array('index', $operations, true);

        if (!$hasIndex && ($input->getOption('with-grid') || null !== $input->getOption('grid'))) {
            throw new RuntimeCommandException('A grid needs the "index" operation.');
        }

        // Everything is checked before the first file is written
        $formType = $this->getDedicatedClass($input, $generator, $entity, 'form', 'Form\\', 'Type');
        $grid = $this->getDedicatedClass($input, $generator, $entity, 'grid', 'Grid\\', 'Grid');
        $commands = [];
        $gridActions = [];

        if ($input->getOption('with-form')) {
            $commands['make:form'] = ['name' => '\\' . $formType, 'bound-class' => '\\' . $entity->getName()];
        }

        if ($input->getOption('with-grid')) {
            $commands['sylius:make:grid'] = ['entity' => $entity->getName()];
            $gridActions = ['create', 'update', 'delete', 'bulk_delete'];
        }

        foreach (array_keys($commands) as $commandName) {
            if (null === $this->application || !$this->application->has($commandName)) {
                throw new RuntimeCommandException(sprintf('The "%s" command is not available.', $commandName));
            }
        }

        $editor = $this->createEditor($entity);
        $files = [];

        if ($hasIndex && null === $grid) {
            if (null !== $this->defaultGrid) {
                $grid = $entity->getName();
                $gridActions = $this->defaultGrid['actions'] ?? [];
            } elseif (null !== $repository = $this->getRepositoryWithoutPaginator($entity)) {
                $repositoryEditor = $this->createEditor($repository);
                $repositoryEditor->addTrait(CreatePaginatorTrait::class);
                $files[(string) $repository->getFileName()] = $repositoryEditor->getSourceCode();
            }
        }

        foreach ($commands as $commandName => $arguments) {
            $this->runCommand($commandName, $arguments, $io);
        }

        $admin = $input->getOption('admin') ?? $this->adminUiEnabled;

        $editor->addAttribute($this->createAttribute($editor, $operations, $formType, $grid, (bool) $admin));

        if (!$entity->implementsInterface(ResourceInterface::class)) {
            $editor->addInterface(ResourceInterface::class);
        }

        $files[(string) $entity->getFileName()] = $editor->getSourceCode();

        foreach ($files as $path => $sourceCode) {
            $generator->dumpFile($path, $sourceCode);
        }

        $generator->writeChanges();

        $this->writeSuccessMessage($io);
        $this->writeNotes($io, $entity, $operations, $gridActions, null === $formType);

        $io->text('Next: check the operations with the <info>sylius:debug:resource</info> command.');
    }

    /**
     * @return \ReflectionClass<object>
     */
    private function getEntity(InputInterface $input, Generator $generator): \ReflectionClass
    {
        $name = $input->getArgument('entity');

        if (!is_string($name) || '' === $name) {
            throw new RuntimeCommandException('The "entity" argument is required.');
        }

        // The entity namespace comes first, as a short name can also be a PHP class (e.g. Locale)
        $class = sprintf('%s\\Entity\\%s', $generator->getRootNamespace(), ltrim($name, '\\'));

        if (!class_exists($class)) {
            $class = ltrim($name, '\\');
        }

        if (!class_exists($class)) {
            throw new RuntimeCommandException(sprintf('Entity "%s" not found. Create it with the "make:entity" command first.', $name));
        }

        $entity = new \ReflectionClass($class);
        $error = $this->getEntityError($entity);

        if (null !== $error) {
            throw new RuntimeCommandException(sprintf('"%s" %s', $class, $error));
        }

        return $entity;
    }

    /**
     * @return list<string>
     */
    private function getOperations(InputInterface $input): array
    {
        /** @var list<string> $names */
        $names = $input->getOption('operation') ?: self::DEFAULT_OPERATIONS;
        $unknownNames = array_diff($names, array_keys(self::OPERATIONS));

        if ([] !== $unknownNames) {
            throw new RuntimeCommandException(sprintf('Unknown operation "%s". Available operations: %s.', implode('", "', $unknownNames), implode(', ', array_keys(self::OPERATIONS))));
        }

        return array_values(array_intersect(array_keys(self::OPERATIONS), $names));
    }

    /**
     * @return list<class-string>
     */
    private function getEntities(): array
    {
        $entities = [];

        foreach ($this->managerRegistry?->getManagers() ?? [] as $manager) {
            foreach ($manager->getMetadataFactory()->getAllMetadata() as $metadata) {
                $entity = $metadata->getReflectionClass();

                if (null === $this->getEntityError($entity)) {
                    $entities[] = $entity->getName();
                }
            }
        }

        sort($entities);

        return $entities;
    }

    /**
     * @param \ReflectionClass<covariant object> $entity
     */
    private function getEntityError(\ReflectionClass $entity): ?string
    {
        $metadata = $this->managerRegistry?->getManagerForClass($entity->getName())?->getClassMetadata($entity->getName());

        if (null === $metadata) {
            return 'is not a Doctrine entity.';
        }

        if ($entity->isAbstract() || ($metadata instanceof ClassMetadata && $metadata->isMappedSuperclass)) {
            return 'cannot be a resource, as it is abstract or a mapped superclass.';
        }

        if (!$this->isEditable($entity)) {
            return 'cannot be updated, as it is not part of your project.';
        }

        if ([] !== $entity->getAttributes(AsResource::class)) {
            return 'already is a resource.';
        }

        if (!$entity->hasMethod('getId')) {
            return 'must have a "getId()" method to be a resource.';
        }

        $alias = $this->getAlias($entity);

        foreach ($this->resourceRegistry->getAll() as $resource) {
            if ($alias === $resource->getAlias() && $entity->getName() !== $resource->getClass('model')) {
                return sprintf('needs its own alias, as "%s" already is the one of "%s". Add the "#[AsResource]" attribute yourself, with its "alias" argument.', $alias, $resource->getClass('model'));
            }
        }

        return null;
    }

    /**
     * The alias given by the bundle to a resource without "alias" argument.
     *
     * @param \ReflectionClass<covariant object> $entity
     */
    private function getAlias(\ReflectionClass $entity): string
    {
        return 'app.' . u($entity->getShortName())->trimSuffix('Resource')->snake()->toString();
    }

    /**
     * @param \ReflectionClass<covariant object> $class
     */
    private function isEditable(\ReflectionClass $class): bool
    {
        $path = (string) $class->getFileName();

        return Path::isBasePath($this->projectDir, $path) && !Path::isBasePath($this->projectDir . '/vendor', $path);
    }

    /**
     * @param \ReflectionClass<covariant object> $entity
     */
    private function getDedicatedClass(InputInterface $input, Generator $generator, \ReflectionClass $entity, string $option, string $namespace, string $suffix): ?string
    {
        $class = $input->getOption($option);

        if (is_string($class)) {
            if ($input->getOption('with-' . $option)) {
                throw new RuntimeCommandException(sprintf('The "--%1$s" and "--with-%1$s" options cannot be used together.', $option));
            }

            if (!class_exists($class)) {
                throw new RuntimeCommandException(sprintf('Class "%s" not found.', $class));
            }

            return ltrim($class, '\\');
        }

        if (!$input->getOption('with-' . $option)) {
            return null;
        }

        $class = $generator->createClassNameDetails($entity->getShortName(), $namespace, $suffix)->getFullName();

        if (class_exists($class)) {
            throw new RuntimeCommandException(sprintf('"%1$s" already exists. To use it for this resource, replace "--with-%2$s" by "--%2$s=\'%1$s\'".', $class, $option));
        }

        return $class;
    }

    /**
     * @param array<string, string> $arguments
     */
    private function runCommand(string $name, array $arguments, ConsoleStyle $io): void
    {
        $input = new ArrayInput($arguments);
        $input->setInteractive(false);

        if (Command::SUCCESS !== $this->application?->find($name)->run($input, $io)) {
            throw new RuntimeCommandException(sprintf('The "%s" command failed.', $name));
        }
    }

    /**
     * Without a grid, the index operation uses the "createPaginator" method of the repository.
     *
     * @param \ReflectionClass<covariant object> $entity
     *
     * @return \ReflectionClass<covariant object>|null
     */
    private function getRepositoryWithoutPaginator(\ReflectionClass $entity): ?\ReflectionClass
    {
        $metadata = $this->managerRegistry?->getManagerForClass($entity->getName())?->getClassMetadata($entity->getName());
        $repositoryClass = $metadata instanceof ClassMetadata ? $metadata->customRepositoryClassName : null;

        if (null === $repositoryClass || !is_subclass_of($repositoryClass, EntityRepository::class)) {
            return null;
        }

        $repository = new \ReflectionClass($repositoryClass);

        return $repository->hasMethod('createPaginator') || !$this->isEditable($repository) ? null : $repository;
    }

    /**
     * @param \ReflectionClass<covariant object> $class
     */
    private function createEditor(\ReflectionClass $class): ClassSourceEditor
    {
        try {
            return new ClassSourceEditor((string) file_get_contents((string) $class->getFileName()), $class->getName());
        } catch (\InvalidArgumentException $exception) {
            throw new RuntimeCommandException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param list<string> $operations
     */
    private function createAttribute(ClassSourceEditor $editor, array $operations, ?string $formType, ?string $grid, bool $admin): string
    {
        $lines = [$editor->import(AsResource::class) . '('];

        if ($admin) {
            $lines[] = "    section: 'admin',";
        }

        if (null !== $formType) {
            $lines[] = sprintf('    formType: %s::class,', $editor->import($formType));
        }

        if ($admin) {
            $lines[] = "    templatesDir: '@SyliusAdminUi/crud',";
            $lines[] = "    routePrefix: '/admin',";
        }

        $lines[] = '    operations: [';

        foreach ($operations as $operation) {
            $arguments = 'index' === $operation && null !== $grid ? sprintf('grid: %s::class', $editor->import($grid)) : '';
            $lines[] = sprintf('        new %s(%s),', $editor->import(self::OPERATIONS[$operation]), $arguments);
        }

        $lines[] = '    ],';
        $lines[] = ')';

        return implode("\n", $lines);
    }

    /**
     * @param \ReflectionClass<covariant object> $entity
     * @param list<string> $operations
     * @param list<string> $gridActions
     */
    private function writeNotes(ConsoleStyle $io, \ReflectionClass $entity, array $operations, array $gridActions, bool $defaultForm): void
    {
        $missingOperations = array_diff($gridActions, $operations);

        if ([] !== $missingOperations) {
            $io->warning(sprintf('The grid has actions without operation: %s. Add these operations, or remove the actions from the grid.', implode(', ', $missingOperations)));
        }

        if ($defaultForm && !$this->formFieldGuessingEnabled && [] !== array_intersect(['create', 'update'], $operations)) {
            $io->note('The default form is used. Enable "sylius_resource.default_form.field_guessing" to improve its fields, or run the command with "--with-form" to use your own form type.');
        }

        foreach ($this->mapping['paths'] ?? [] as $path) {
            if (Path::isBasePath($path, (string) $entity->getFileName())) {
                return;
            }
        }

        $io->warning(sprintf('The resource will not be found: add the directory of "%s" to "sylius_resource.mapping.paths".', $entity->getName()));
    }
}
