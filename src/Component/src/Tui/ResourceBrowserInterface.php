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

use Symfony\Component\Tui\Terminal\TerminalInterface;

/**
 * The resources in the terminal: runs until the user quits, or draws the screen after some keys.
 *
 * @experimental
 */
interface ResourceBrowserInterface
{
    /**
     * Runs until the user quits.
     *
     * @param string|null $resource the alias of a resource or the name of its index operation, to open it right away
     */
    public function run(?string $resource = null, ?TerminalInterface $terminal = null): void;

    /**
     * The screen after these keys, as HTML or as plain text: for the documentation, and to check the layout without a terminal.
     *
     * @param list<string> $keys raw terminal input, one key each
     */
    public function snapshot(int $columns, int $rows, ?string $resource = null, array $keys = [], bool $html = false): string;

    /**
     * The name of the index operation of a resource, from its alias or this name.
     */
    public function resolve(string $resource): ?string;
}
