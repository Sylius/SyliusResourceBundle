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
 * Delegates to the first guesser supporting the class.
 *
 * @experimental
 */
final class ChainFieldGuesser implements FieldGuesserInterface
{
    /** @param iterable<FieldGuesserInterface> $fieldGuessers */
    public function __construct(private readonly iterable $fieldGuessers)
    {
    }

    public function supports(string $class): bool
    {
        return null !== $this->getFieldGuesser($class);
    }

    public function guess(string $class): array
    {
        return $this->getFieldGuesser($class)?->guess($class) ?? [];
    }

    private function getFieldGuesser(string $class): ?FieldGuesserInterface
    {
        foreach ($this->fieldGuessers as $fieldGuesser) {
            if ($fieldGuesser->supports($class)) {
                return $fieldGuesser;
            }
        }

        return null;
    }
}
