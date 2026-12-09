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
 * Guesses how to display an object as text, e.g. as a choice label for a relation.
 *
 * @experimental
 */
interface LabelPropertyGuesserInterface
{
    /**
     * @param class-string $class
     *
     * @return string|null the property path to display, or null when the object can be cast to string or has no readable label property
     */
    public function guess(string $class): ?string;
}
