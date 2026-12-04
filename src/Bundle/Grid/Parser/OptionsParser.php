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

namespace Sylius\Bundle\ResourceBundle\Grid\Parser;

use Sylius\Bundle\ResourceBundle\Controller\BcLayerRequestTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class OptionsParser implements OptionsParserInterface, VariablesAwareOptionsParserInterface
{
    use BcLayerRequestTrait;

    private ContainerInterface $container;

    private ExpressionLanguage $expression;

    private PropertyAccessorInterface $propertyAccessor;

    public function __construct(
        ContainerInterface $container,
        ExpressionLanguage $expression,
        PropertyAccessorInterface $propertyAccessor,
    ) {
        $this->container = $container;
        $this->expression = $expression;
        $this->propertyAccessor = $propertyAccessor;
    }

    /**
     * @param array|object|null $data
     */
    public function parseOptions(array $parameters, Request $request, $data = null): array
    {
        return $this->doParseOptions($parameters, fn (string $key): mixed => $this->getFromRequest($request, $key), $data);
    }

    /**
     * @param array<array-key, mixed> $parameters
     * @param array<string, mixed> $variables
     * @param array<array-key, mixed>|object|null $data
     *
     * @return array<array-key, mixed>
     */
    public function parseOptionsWithVariables(array $parameters, array $variables, mixed $data = null): array
    {
        return $this->doParseOptions($parameters, static fn (string $key): mixed => $variables[$key] ?? null, $data);
    }

    /**
     * @param array<array-key, mixed> $parameters
     * @param callable(string): mixed $resolveVariable
     * @param array<array-key, mixed>|object|null $data
     *
     * @return array<array-key, mixed>
     */
    private function doParseOptions(array $parameters, callable $resolveVariable, $data): array
    {
        return array_map(
            /**
             * @param mixed $parameter
             *
             * @return mixed
             */
            function ($parameter) use ($resolveVariable, $data) {
                if (is_array($parameter)) {
                    return $this->doParseOptions($parameter, $resolveVariable, $data);
                }

                return $this->parseOption($parameter, $resolveVariable, $data);
            },
            $parameters,
        );
    }

    /**
     * @param mixed $parameter
     * @param callable(string): mixed $resolveVariable
     * @param array|object|null $data
     *
     * @return mixed
     */
    private function parseOption($parameter, callable $resolveVariable, $data)
    {
        if (!is_string($parameter)) {
            return $parameter;
        }

        if (0 === strpos($parameter, '$')) {
            return $resolveVariable(substr($parameter, 1));
        }

        if (0 === strpos($parameter, 'expr:')) {
            return $this->parseOptionExpression(substr($parameter, 5), $resolveVariable);
        }

        if (0 === strpos($parameter, 'resource.')) {
            return $this->parseOptionResourceField(substr($parameter, 9), $data);
        }

        if (0 === strpos($parameter, 'resource[')) {
            return $this->parseOptionResourceField(substr($parameter, 8), $data);
        }

        return $parameter;
    }

    /**
     * @param callable(string): mixed $resolveVariable
     *
     * @return mixed
     */
    private function parseOptionExpression(string $expression, callable $resolveVariable)
    {
        $expression = (string) preg_replace_callback(
            '/\$(\w+)/',
            /** @return callable */
            function (array $matches) use ($resolveVariable) {
                $variable = $resolveVariable($matches[1]);

                return is_string($variable) ? sprintf('"%s"', addslashes($variable)) : $variable;
            },
            $expression,
        );

        return $this->expression->evaluate($expression, ['container' => $this->container]);
    }

    /**
     * @param array|object|null $data
     *
     * @return mixed
     */
    private function parseOptionResourceField(string $value, $data)
    {
        return $this->propertyAccessor->getValue($data, $value);
    }
}
