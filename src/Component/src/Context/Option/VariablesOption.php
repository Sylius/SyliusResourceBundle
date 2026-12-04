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

namespace Sylius\Resource\Context\Option;

/**
 * The values of the page an operation runs on (e.g. ['productId' => 42]), without depending on the request:
 * the route parameters in HTTP, or values given by hand elsewhere (e.g. the props of a live component).
 * They resolve the "$name" placeholders of the grids and are available as "variables" in their "@=" expressions.
 *
 * @experimental
 */
final class VariablesOption
{
    /** @param array<string, mixed> $variables */
    public function __construct(private array $variables)
    {
    }

    /** @return array<string, mixed> */
    public function variables(): array
    {
        return $this->variables;
    }

    /**
     * The route parameters, without the route defaults starting with "_" (e.g. "_sylius").
     *
     * @param array<array-key, mixed> $routeParameters
     */
    public static function fromRouteParameters(array $routeParameters): self
    {
        return new self(array_filter(
            $routeParameters,
            static fn (int|string $name): bool => is_string($name) && !str_starts_with($name, '_'),
            \ARRAY_FILTER_USE_KEY,
        ));
    }
}
