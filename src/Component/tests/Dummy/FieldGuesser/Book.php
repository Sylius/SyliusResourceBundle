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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    public string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $summary = null;

    #[ORM\Column(type: 'integer')]
    public int $pageCount = 0;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    public string $price = '0';

    #[ORM\Column(type: 'float', nullable: true)]
    public ?float $rating = null;

    #[ORM\Column(type: 'boolean')]
    public bool $available = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(type: 'date')]
    public ?\DateTime $releasedOn = null;

    #[ORM\Column(type: 'time_immutable', nullable: true)]
    public ?\DateTimeImmutable $readingTime = null;

    #[ORM\Column(type: 'string', enumType: BookStatus::class)]
    public BookStatus $status = BookStatus::Draft;

    #[ORM\Column(type: 'string', nullable: true, enumType: BookStatus::class)]
    public ?BookStatus $previousStatus = null;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    public array $metadata = [];

    /** @var list<string> */
    #[ORM\Column(type: 'simple_array', nullable: true)]
    public ?array $keywords = null;

    #[ORM\Column(type: 'datetime')]
    public ?\DateTime $createdAt = null;

    #[ORM\Embedded(class: Publication::class)]
    public Publication $publication;

    #[ORM\ManyToOne(targetEntity: Author::class)]
    #[ORM\JoinColumn(nullable: false)]
    public ?Author $author = null;

    #[ORM\ManyToOne(targetEntity: Country::class)]
    #[ORM\JoinColumn(referencedColumnName: 'code')]
    public ?Country $country = null;

    #[ORM\ManyToOne(targetEntity: Edition::class)]
    #[ORM\JoinColumn(referencedColumnName: 'uuid')]
    public ?Edition $edition = null;

    /** @var Collection<int, Category> */
    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'books')]
    public Collection $categories;

    /** @var Collection<int, Tag> */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    public Collection $tags;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'book')]
    public Collection $reviews;

    public function __construct()
    {
        $this->publication = new Publication();
        $this->categories = new ArrayCollection();
        $this->tags = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }
}
