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

namespace Standalone\Entity;

use Doctrine\ORM\Mapping as ORM;
use Standalone\Grid\BookGrid;
use Sylius\Resource\Metadata\AsResource;
use Sylius\Resource\Metadata\Create;
use Sylius\Resource\Metadata\Delete;
use Sylius\Resource\Metadata\Index;
use Sylius\Resource\Metadata\Show;
use Sylius\Resource\Metadata\Update;
use Sylius\Resource\Model\ResourceInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

#[ORM\Entity]
#[AsResource(templatesDir: 'book')]
#[Index(grid: BookGrid::class)]
#[Index(shortName: 'list', path: 'books/list', template: 'book/list.html.twig')]
#[Create]
#[Update]
#[Show]
#[Delete]
class Book implements ResourceInterface
{
    #[ORM\Id]
    #[ORM\Column]
    #[ORM\GeneratedValue]
    public ?int $id = null;

    #[ORM\Column]
    #[NotBlank]
    public ?string $title = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}
