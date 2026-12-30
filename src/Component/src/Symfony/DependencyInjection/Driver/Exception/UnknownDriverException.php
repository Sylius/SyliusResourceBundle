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

namespace Sylius\Resource\Symfony\DependencyInjection\Driver\Exception;

class UnknownDriverException extends \Exception
{
    public function __construct(string $driver)
    {
        parent::__construct(sprintf(
            'Unknown driver "%s".',
            $driver,
        ));
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Exception\UnknownDriverException::class, false)) {
    class_alias(UnknownDriverException::class, \Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Exception\UnknownDriverException::class);
}
