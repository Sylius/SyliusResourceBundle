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

namespace Sylius\Resource\Tests\Tui;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Tui\FormInputs;
use Sylius\Resource\Metadata\ApplyStateMachineTransition;
use Sylius\Resource\Metadata\BulkDelete;
use Sylius\Resource\Metadata\BulkUpdate;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Resource\Factory\ResourceClassListFactoryInterface;
use Sylius\Resource\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use Sylius\Resource\Metadata\Resource\ResourceClassList;
use Sylius\Resource\Metadata\Resource\ResourceMetadataCollection;
use Sylius\Resource\Metadata\ResourceMetadata;
use Sylius\Resource\Metadata\Show;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Tui\CrudOperations;
use Sylius\Resource\Tui\ResourceOperations;

final class ResourceOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(FormInputs::class)) {
            self::markTestSkipped('The resource TUI needs a grid with its terminal interface.');
        }
    }

    #[Test]
    public function it_picks_the_operations_a_terminal_can_run(): void
    {
        $operations = $this->getAll(
            new Index(name: 'index', grid: 'app_book'),
            new Create(name: 'create'),
            new Update(name: 'update'),
            new Update(name: 'second_update'),
            new Delete(name: 'delete'),
            new Show(name: 'show'),
            new ApplyStateMachineTransition(name: 'publish', stateMachineTransition: 'publish'),
            new BulkDelete(name: 'bulk_delete'),
            new BulkUpdate(name: 'bulk_publish', stateMachineTransition: 'publish'),
            new BulkUpdate(name: 'bulk_update'),
        )['index'];

        self::assertSame('app.book', $operations->alias);
        self::assertSame('Books', $operations->label);
        self::assertSame('Book', $operations->singularLabel);
        self::assertSame('app_book', $operations->grid);
        self::assertSame('create', $operations->create?->getName());
        self::assertSame('update', $operations->update?->getName());
        self::assertSame('delete', $operations->delete?->getName());
        self::assertSame(['publish'], array_map(CrudOperations::getTransitionName(...), $operations->transitions));
        self::assertSame('bulk_delete', $operations->bulkDelete?->getName());
        self::assertSame(['publish'], array_map(CrudOperations::getTransitionName(...), $operations->bulkTransitions));
        self::assertTrue($operations->hasBulkOperations());
    }

    #[Test]
    public function it_leaves_out_the_operations_that_do_not_write(): void
    {
        $operations = $this->getAll(
            new Index(name: 'index', grid: 'app_book'),
            new Update(name: 'preview', write: false),
            new Update(name: 'update'),
        )['index'];

        self::assertSame('update', $operations->update?->getName());
    }

    #[Test]
    public function it_keeps_a_create_with_a_transition_as_the_create(): void
    {
        $operations = $this->getAll(
            new Index(name: 'index', grid: 'app_book'),
            new Create(name: 'create', stateMachineTransition: 'publish'),
        )['index'];

        self::assertSame('create', $operations->create?->getName());
        self::assertSame([], $operations->transitions);
    }

    #[Test]
    public function it_leaves_out_a_resource_without_an_index_on_a_grid(): void
    {
        self::assertSame([], $this->getAll(new Index(name: 'index'), new Create(name: 'create')));
    }

    /**
     * @return array<string, CrudOperations>
     */
    private function getAll(object ...$operations): array
    {
        $resource = new ResourceMetadata(alias: 'app.book', name: 'book', pluralName: 'books', applicationName: 'app', operations: $operations);

        $classListFactory = new class() implements ResourceClassListFactoryInterface {
            public function create(): ResourceClassList
            {
                return new ResourceClassList([\stdClass::class]);
            }
        };
        $metadataFactory = new class($resource) implements ResourceMetadataCollectionFactoryInterface {
            public function __construct(private readonly ResourceMetadata $resource)
            {
            }

            public function create(string $resourceClass): ResourceMetadataCollection
            {
                return new ResourceMetadataCollection([$this->resource]);
            }
        };

        return (new ResourceOperations($classListFactory, $metadataFactory, new FormInputs()))->getAll();
    }
}
