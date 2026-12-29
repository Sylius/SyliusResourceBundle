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

namespace Sylius\Bundle\ResourceBundle\Form\Registry;

interface_exists(\Sylius\Resource\Symfony\Form\Registry\FormTypeRegistryInterface::class);

if (false) {
    /** @deprecated since Sylius Resource 1.15, use "\Sylius\Resource\Symfony\Form\Registry\FormTypeRegistryInterface" instead. */
    interface FormTypeRegistryInterface extends \Sylius\Resource\Symfony\Form\Registry\FormTypeRegistryInterface
    {
    }
}
