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

namespace Sylius\Bundle\ResourceBundle\Storage;

class_exists(\Sylius\Resource\Storage\CookieStorage::class);

if (false) {
    /** @deprecated since Sylius Resource 1.15, use "\Sylius\Resource\Storage\CookieStorage" instead. */
    final class CookieStorage extends \Sylius\Resource\Storage\CookieStorage
    {
    }
}
