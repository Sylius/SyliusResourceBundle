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

/**
 * The resources a terminal can manage, the ones with an index on a grid.
 *
 * @experimental
 */
interface ResourceOperationsInterface
{
    /**
     * @return array<string, CrudOperations> the operations of each resource by the name of its index operation
     */
    public function getAll(): array;
}
