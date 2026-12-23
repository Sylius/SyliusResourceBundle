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

namespace Sylius\Resource\Tui;

use Sylius\Component\Grid\Tui\FormInputsInterface;
use Sylius\Resource\Metadata\BulkOperationInterface;
use Sylius\Resource\Metadata\CollectionOperationInterface;
use Sylius\Resource\Metadata\CreateOperationInterface;
use Sylius\Resource\Metadata\DeleteOperationInterface;
use Sylius\Resource\Metadata\GridAwareOperationInterface;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\Metadata\Resource\Factory\ResourceClassListFactoryInterface;
use Sylius\Resource\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use Sylius\Resource\Metadata\ResourceMetadata;
use Sylius\Resource\Metadata\Show;
use Sylius\Resource\Metadata\StateMachineAwareOperationInterface;
use Sylius\Resource\Metadata\UpdateOperationInterface;

/**
 * The resources with an index on a grid, and the operations of each one a terminal can run:
 * create, update, delete, the transitions of its state machine, and the bulk delete and transitions.
 *
 * @experimental
 */
final class ResourceOperations implements ResourceOperationsInterface
{
    public function __construct(
        private readonly ResourceClassListFactoryInterface $resourceClassListFactory,
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadataCollectionFactory,
        private readonly FormInputsInterface $formInputs,
    ) {
    }

    public function getAll(): array
    {
        $resources = [];

        foreach ($this->resourceClassListFactory->create() as $class) {
            /** @var class-string $resourceClass */
            $resourceClass = $class;

            foreach ($this->resourceMetadataCollectionFactory->create($resourceClass) as $resource) {
                if (!$resource instanceof ResourceMetadata) {
                    continue;
                }

                $index = null;
                $create = null;
                $update = null;
                $delete = null;
                $transitions = [];
                $bulkDelete = null;
                $bulkTransitions = [];

                foreach ($resource->getOperations() ?? [] as $operation) {
                    // A show has no place in this CRUD: the object of a row is shown from its properties.
                    // An operation that does not write has nothing to run here.
                    if ($operation instanceof Show || (!$operation instanceof CollectionOperationInterface && false === $operation->canWrite())) {
                        continue;
                    }

                    // A bulk operation runs on the rows ticked: a delete, or a transition of the state machine
                    if ($operation instanceof BulkOperationInterface) {
                        match (true) {
                            $operation instanceof DeleteOperationInterface => $bulkDelete ??= $operation,
                            $operation instanceof StateMachineAwareOperationInterface && null !== $operation->getStateMachineTransition() => $bulkTransitions[] = $operation,
                            default => null,
                        };

                        continue;
                    }

                    match (true) {
                        $operation instanceof CollectionOperationInterface && $operation instanceof GridAwareOperationInterface && null !== $operation->getGrid() => $index ??= $operation,
                        // Before the transitions: a create may apply one to its new object
                        $operation instanceof CreateOperationInterface => $create ??= $operation,
                        // An update with a transition of its state machine is a transition, with a form or not
                        $operation instanceof StateMachineAwareOperationInterface && null !== $operation->getStateMachineTransition() => $transitions[] = $operation,
                        $operation instanceof UpdateOperationInterface => $update ??= $operation,
                        $operation instanceof DeleteOperationInterface => $delete ??= $operation,
                        default => null,
                    };
                }

                if (null === $index) {
                    continue;
                }

                [$label, $singularLabel] = $this->getLabels($resource);

                $resources[(string) $index->getName()] = new CrudOperations(
                    (string) $resource->getAlias(),
                    $label,
                    $singularLabel,
                    (string) $index->getGrid(),
                    $index,
                    $create instanceof Operation ? $create : null,
                    $update instanceof Operation ? $update : null,
                    $delete instanceof Operation ? $delete : null,
                    $transitions,
                    $bulkDelete instanceof Operation ? $bulkDelete : null,
                    $bulkTransitions,
                );
            }
        }

        ksort($resources);

        return $resources;
    }

    /**
     * The labels of the admin, "{application}.ui.{plural name}" and "{application}.ui.{name}", a key read as its last
     * part when it is not translated ("Subscriptions").
     *
     * @return array{string, string}
     */
    private function getLabels(ResourceMetadata $resource): array
    {
        $alias = (string) $resource->getAlias();
        $applicationName = $resource->getApplicationName() ?? strstr($alias, '.', true);
        $name = $resource->getName() ?? substr((string) strrchr($alias, '.'), 1);
        $pluralName = $resource->getPluralName() ?? $name;

        return [
            $this->formInputs->translate(\sprintf('%s.ui.%s', $applicationName, $pluralName)),
            $this->formInputs->translate(\sprintf('%s.ui.%s', $applicationName, $name)),
        ];
    }
}
