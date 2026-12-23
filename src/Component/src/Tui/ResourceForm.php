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

use Sylius\Component\Grid\Tui\FormInput;

/**
 * The form of an operation as inputs, after a submit or not.
 *
 * @experimental
 */
final class ResourceForm
{
    /**
     * @param list<FormInput> $inputs
     * @param list<string> $errors the errors of the form itself, or of its write
     * @param object|array<array-key, mixed>|null $data the object of the form, the one it made from its data class after a submit, or its array without a data class
     */
    public function __construct(
        public readonly array $inputs,
        public readonly array $errors,
        public readonly bool $valid,
        public readonly object|array|null $data = null,
    ) {
    }
}
