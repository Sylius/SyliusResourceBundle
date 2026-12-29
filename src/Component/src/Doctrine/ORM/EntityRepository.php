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

namespace Sylius\Resource\Doctrine\ORM;

use Doctrine\ORM\EntityRepository as BaseEntityRepository;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;

/** @psalm-suppress DeprecatedInterface */
class EntityRepository extends BaseEntityRepository implements RepositoryInterface
{
    use ResourceRepositoryTrait;
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository::class, false)) {
    class_alias(EntityRepository::class, \Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository::class);
}
