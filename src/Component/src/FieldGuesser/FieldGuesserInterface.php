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

namespace Sylius\Resource\FieldGuesser;

/**
 * Guesses the fields of a class from its persistence metadata,
 * so default forms, grids or show pages can be built from them.
 *
 * @experimental
 */
interface FieldGuesserInterface
{
    public function supports(string $class): bool;

    /**
     * @param class-string $class
     *
     * @return list<GuessedField>
     */
    public function guess(string $class): array;
}
