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

use Sylius\Resource\Metadata\ApplyStateMachineTransition;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\Metadata\StateMachineAwareOperationInterface;

/**
 * The operations of a resource a terminal can run, around the grid of its index.
 *
 * @experimental
 */
final class CrudOperations
{
    /**
     * @param list<Operation&StateMachineAwareOperationInterface> $transitions
     * @param list<Operation&StateMachineAwareOperationInterface> $bulkTransitions the transitions of several objects at once
     * @param string $label the name of the resource, as the admin translates it: "{application}.ui.{plural name}"
     * @param string $singularLabel the name of one, as the admin translates it: "{application}.ui.{name}"
     */
    public function __construct(
        public readonly string $alias,
        public readonly string $label,
        public readonly string $singularLabel,
        public readonly string $grid,
        public readonly Operation $index,
        public readonly ?Operation $create = null,
        public readonly ?Operation $update = null,
        public readonly ?Operation $delete = null,
        public readonly array $transitions = [],
        public readonly ?Operation $bulkDelete = null,
        public readonly array $bulkTransitions = [],
    ) {
    }

    /**
     * Whether some operations run on several objects at once, the rows ticked in the grid.
     */
    public function hasBulkOperations(): bool
    {
        return null !== $this->bulkDelete || [] !== $this->bulkTransitions;
    }

    /**
     * Whether a transition has values to fill first: an update with a form, unlike an ApplyStateMachineTransition,
     * whose form type is only the default one of the resource.
     */
    public static function hasForm(Operation $transition): bool
    {
        return !$transition instanceof ApplyStateMachineTransition && null !== $transition->getFormType();
    }

    /**
     * The name of a transition, as a label: "accept".
     */
    public static function getTransitionName(StateMachineAwareOperationInterface $transition): string
    {
        return (string) $transition->getStateMachineTransition();
    }
}
