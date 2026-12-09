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

namespace Sylius\Resource\Tests\FieldGuesser;

use PHPUnit\Framework\TestCase;
use Sylius\Resource\FieldGuesser\LabelPropertyGuesser;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Author;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Category;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Country;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Edition;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Tag;

final class LabelPropertyGuesserTest extends TestCase
{
    public function testItPrefersToString(): void
    {
        // Category also has a public "title" property
        self::assertNull((new LabelPropertyGuesser())->guess(Category::class));
    }

    public function testItUsesACommonReadableProperty(): void
    {
        self::assertSame('name', (new LabelPropertyGuesser())->guess(Author::class), 'getter');
        self::assertSame('name', (new LabelPropertyGuesser())->guess(Country::class), 'public property');
    }

    public function testItGuessesNothingWithoutLabelProperty(): void
    {
        self::assertNull((new LabelPropertyGuesser())->guess(Tag::class));
        self::assertNull((new LabelPropertyGuesser())->guess(Edition::class));
    }

    public function testItCanBeConfigured(): void
    {
        self::assertSame('code', (new LabelPropertyGuesser(['label', 'code']))->guess(Country::class));
        self::assertSame('slug', (new LabelPropertyGuesser(['slug']))->guess(Tag::class));
    }
}
