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

namespace Sylius\Resource\Tests\Dummy\FieldGuesser;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class Publication
{
    #[ORM\Column(type: 'string')]
    public string $place = '';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $date = null;
}
