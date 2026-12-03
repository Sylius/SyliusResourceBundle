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
use Sylius\Resource\Doctrine\ORM\FieldGuesser\FieldGuesser;
use Sylius\Resource\FieldGuesser\ChainFieldGuesser;
use Sylius\Resource\FieldGuesser\FieldGuesserInterface;
use Sylius\Resource\FieldGuesser\GuessedField;
use Sylius\Resource\FieldGuesser\GuessedFieldType;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Book;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Country;
use Sylius\Resource\Tests\Dummy\FieldGuesser\SingleManagerRegistry;

final class ChainFieldGuesserTest extends TestCase
{
    public function testItUsesTheFirstGuesserSupportingTheClass(): void
    {
        $bookGuesser = new class() implements FieldGuesserInterface {
            public function supports(string $class): bool
            {
                return Book::class === $class;
            }

            public function guess(string $class): array
            {
                return [new GuessedField('title', GuessedFieldType::Text)];
            }
        };

        $chain = new ChainFieldGuesser([$bookGuesser, new FieldGuesser(new SingleManagerRegistry())]);

        self::assertTrue($chain->supports(Book::class));
        self::assertEquals([new GuessedField('title', GuessedFieldType::Text)], $chain->guess(Book::class));
        self::assertSame(['code', 'name'], array_map(static fn (GuessedField $field): string => $field->name, $chain->guess(Country::class)));
    }

    public function testItGuessesNoFieldsWhenNoGuesserSupportsTheClass(): void
    {
        $chain = new ChainFieldGuesser([new FieldGuesser(new SingleManagerRegistry())]);

        self::assertFalse($chain->supports(\stdClass::class));
        self::assertSame([], $chain->guess(\stdClass::class));
    }
}
