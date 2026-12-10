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

namespace Sylius\Resource\Model;

trait ToggleableTrait
{
    /** @var bool */
    protected $enabled = true;

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(?bool $enabled): void
    {
        $this->enabled = (bool) $enabled;
    }

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function disable(): void
    {
        $this->enabled = false;
    }
}

if (!class_exists(\Sylius\Component\Resource\Model\ToggleableTrait::class, false) && !trait_exists(\Sylius\Component\Resource\Model\ToggleableTrait::class, false)) {
    class_alias(ToggleableTrait::class, \Sylius\Component\Resource\Model\ToggleableTrait::class);
}
