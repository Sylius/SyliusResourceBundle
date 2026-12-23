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

use Sylius\Resource\Metadata\Operation;

/**
 * The writes of a resource outside of HTTP, through its operations.
 *
 * @experimental
 */
interface ResourceWriterInterface
{
    /**
     * The object an operation works on, for the object of a row of its grid: the provider of the operation loads it
     * from the identifier of the row, as over HTTP from the one of the route, the grid of a resource being free
     * to list other objects (a model for a resource in a DTO, for instance); the object of the row itself without
     * a provider.
     */
    public function load(Operation $operation, mixed $item): ?object;

    /**
     * The objects a bulk operation works on, for the objects of the rows ticked in its grid: its provider loads them
     * from their identifiers, posted as "ids", as the bulk form of the HTML grid does; the objects of the rows
     * themselves without a provider.
     *
     * @param list<mixed> $items
     *
     * @return list<object>
     */
    public function loadMany(Operation $operation, array $items): array;

    /**
     * A new object of the resource, from the factory of its create operation; null without a factory,
     * the form making the object from its data class then, as over HTTP.
     */
    public function create(Operation $operation): ?object;

    /**
     * The form of the operation for this object, as inputs: submitted with these values when given,
     * the inputs carrying the errors of the submit then.
     *
     * @param array<string, string|list<string>>|null $values the value of each input by key
     */
    public function getForm(Operation $operation, ?object $data, ?array $values = null): ResourceForm;

    /**
     * Submits the form of the operation with these values and writes the object when it is valid.
     *
     * @param array<string, string|list<string>> $values the value of each input by key
     */
    public function submit(Operation $operation, ?object $data, array $values): ResourceForm;

    /**
     * Runs the processor of the operation on the object, or on the array of a form without a data class:
     * a delete, a transition, a write.
     *
     * @param object|array<array-key, mixed> $data
     *
     * @return string|null the error, if the write is refused or fails
     */
    public function process(Operation $operation, object|array $data): ?string;

    /**
     * Runs the processor of a bulk operation on the objects, as one write.
     *
     * @param list<object> $data
     *
     * @return array{int, string|null} the number of objects the operation applies to, and the error if the write
     *                                 is refused or fails
     */
    public function processMany(Operation $operation, array $data): array;

    /**
     * A label of the admin, read as its last part when it is not translated.
     */
    public function translate(string $label): string;
}
