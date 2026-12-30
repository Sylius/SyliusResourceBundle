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

namespace Sylius\Resource\Storage;

use Sylius\Resource\Exception\StorageUnavailableException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class SessionStorage implements StorageInterface
{
    /** @var RequestStack|SessionInterface */
    private $requestStack;

    /**
     * @param RequestStack|SessionInterface $requestStack
     */
    public function __construct(/* RequestStack */ $requestStack)
    {
        /** @phpstan-ignore-next-line */
        if (!$requestStack instanceof SessionInterface && !$requestStack instanceof RequestStack) {
            throw new \InvalidArgumentException(sprintf('The first argument of "%s" should be instance of "%s" or "%s"', __METHOD__, SessionInterface::class, RequestStack::class));
        }

        if ($requestStack instanceof SessionInterface) {
            trigger_deprecation(
                'sylius/resource-bundle',
                '1.10',
                'Passing an instance of "%s" as the constructor argument for "%s" is deprecated and will not be supported in 2.0. Pass an instance of "%s" instead.',
                SessionInterface::class,
                self::class,
                RequestStack::class,
            );
        }

        $this->requestStack = $requestStack;
    }

    public function has(string $name): bool
    {
        return $this->getSession()->has($name);
    }

    public function get(string $name, $default = null)
    {
        return $this->getSession()->get($name, $default);
    }

    public function set(string $name, $value): void
    {
        $this->getSession()->set($name, $value);
    }

    public function remove(string $name): void
    {
        $this->getSession()->remove($name);
    }

    public function all(): array
    {
        return $this->getSession()->all();
    }

    /**
     * @throws StorageUnavailableException
     */
    private function getSession(): SessionInterface
    {
        try {
            if ($this->requestStack instanceof SessionInterface) {
                return $this->requestStack;
            }

            /** @phpstan-ignore-next-line */
            return $this->requestStack->getSession();
        } catch (SessionNotFoundException $exception) {
            throw new StorageUnavailableException($exception->getMessage(), $exception);
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Storage\SessionStorage::class, false)) {
    class_alias(SessionStorage::class, \Sylius\Bundle\ResourceBundle\Storage\SessionStorage::class);
}
