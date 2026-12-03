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
 * Uses __toString() when available, then the first readable common property, then "id".
 *
 * @experimental
 */
final class LabelPropertyGuesser implements LabelPropertyGuesserInterface
{
    public const DEFAULT_PROPERTIES = ['name', 'title', 'label', 'code'];

    /** @param list<string> $properties */
    public function __construct(
        private readonly array $properties = self::DEFAULT_PROPERTIES,
        private readonly string $fallbackProperty = 'id',
    ) {
    }

    public function guess(string $class): ?string
    {
        if (method_exists($class, '__toString')) {
            return null;
        }

        foreach ($this->properties as $property) {
            if (self::isReadable($class, $property)) {
                return $property;
            }
        }

        return $this->fallbackProperty;
    }

    /** @param class-string $class */
    private static function isReadable(string $class, string $property): bool
    {
        foreach (['get', 'is', 'has'] as $prefix) {
            $method = $prefix . ucfirst($property);

            if (method_exists($class, $method) && (new \ReflectionMethod($class, $method))->isPublic()) {
                return true;
            }
        }

        return property_exists($class, $property) && (new \ReflectionProperty($class, $property))->isPublic();
    }
}
