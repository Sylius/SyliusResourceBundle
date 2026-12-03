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

namespace Sylius\Resource\Tests\Doctrine\ORM\FieldGuesser;

use PHPUnit\Framework\TestCase;
use Sylius\Resource\Doctrine\ORM\FieldGuesser\FieldGuesser;
use Sylius\Resource\FieldGuesser\GuessedField;
use Sylius\Resource\FieldGuesser\GuessedFieldType;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Author;
use Sylius\Resource\Tests\Dummy\FieldGuesser\BaseEntity;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Book;
use Sylius\Resource\Tests\Dummy\FieldGuesser\BookStatus;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Category;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Country;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Publication;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Review;
use Sylius\Resource\Tests\Dummy\FieldGuesser\SingleManagerRegistry;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Tag;

final class FieldGuesserTest extends TestCase
{
    private FieldGuesser $fieldGuesser;

    protected function setUp(): void
    {
        $this->fieldGuesser = new FieldGuesser(new SingleManagerRegistry());
    }

    public function testItSupportsEntitiesOnly(): void
    {
        self::assertTrue($this->fieldGuesser->supports(Book::class));
        self::assertFalse($this->fieldGuesser->supports(BaseEntity::class), 'mapped superclass');
        self::assertFalse($this->fieldGuesser->supports(Publication::class), 'embeddable');
        self::assertFalse($this->fieldGuesser->supports(\stdClass::class), 'not mapped');
        self::assertFalse($this->fieldGuesser->supports('App\NotAClass'));
        self::assertSame([], $this->fieldGuesser->guess(\stdClass::class));
    }

    public function testItGuessesFieldsFromTheMapping(): void
    {
        $fields = $this->guess(Book::class);

        self::assertArrayNotHasKey('id', $fields, 'generated identifiers are skipped');
        self::assertArrayNotHasKey('metadata', $fields, 'json is skipped');
        self::assertArrayNotHasKey('keywords', $fields, 'simple_array is skipped');

        self::assertEquals(new GuessedField('title', GuessedFieldType::String), $fields['title']);
        self::assertEquals(new GuessedField('summary', GuessedFieldType::Text, true), $fields['summary']);
        self::assertEquals(new GuessedField('pageCount', GuessedFieldType::Integer), $fields['pageCount']);
        self::assertEquals(new GuessedField('price', GuessedFieldType::Decimal), $fields['price']);
        self::assertEquals(new GuessedField('rating', GuessedFieldType::Float, true), $fields['rating']);
        self::assertEquals(new GuessedField('available', GuessedFieldType::Boolean), $fields['available']);
        self::assertEquals(new GuessedField('publishedAt', GuessedFieldType::DateTime, true), $fields['publishedAt']);
        self::assertEquals(new GuessedField('releasedOn', GuessedFieldType::Date), $fields['releasedOn']);
        self::assertEquals(new GuessedField('readingTime', GuessedFieldType::Time, true), $fields['readingTime']);
        self::assertEquals(new GuessedField('createdAt', GuessedFieldType::DateTime), $fields['createdAt']);
        self::assertEquals(new GuessedField('status', GuessedFieldType::Enum, enumClass: BookStatus::class), $fields['status']);
        self::assertEquals(new GuessedField('previousStatus', GuessedFieldType::Enum, true, enumClass: BookStatus::class), $fields['previousStatus']);
    }

    public function testItGuessesEmbeddedFields(): void
    {
        self::assertEquals(
            new GuessedField('publication', GuessedFieldType::Embedded, targetClass: Publication::class, fields: [
                new GuessedField('place', GuessedFieldType::String),
                new GuessedField('date', GuessedFieldType::Date, true),
            ]),
            $this->guess(Book::class)['publication'],
        );
    }

    public function testItGuessesRelations(): void
    {
        $fields = $this->guess(Book::class);

        self::assertEquals(new GuessedField('author', GuessedFieldType::Relation, false, targetClass: Author::class), $fields['author']);
        self::assertEquals(new GuessedField('country', GuessedFieldType::Relation, true, targetClass: Country::class), $fields['country']);
        self::assertEquals(new GuessedField('categories', GuessedFieldType::RelationCollection, targetClass: Category::class), $fields['categories']);
        self::assertEquals(new GuessedField('tags', GuessedFieldType::RelationCollection, targetClass: Tag::class), $fields['tags']);
        self::assertEquals(new GuessedField('reviews', GuessedFieldType::RelationCollection, targetClass: Review::class, inverseSide: true), $fields['reviews']);
        self::assertEquals(new GuessedField('books', GuessedFieldType::RelationCollection, targetClass: Book::class, inverseSide: true), $this->guess(Category::class)['books']);
    }

    public function testItKeepsNaturalIdentifiers(): void
    {
        self::assertSame(['code', 'name'], array_keys($this->guess(Country::class)));
    }

    /**
     * @param class-string $class
     *
     * @return array<string, GuessedField>
     */
    private function guess(string $class): array
    {
        $fields = [];

        foreach ($this->fieldGuesser->guess($class) as $field) {
            $fields[$field->name] = $field;
        }

        return $fields;
    }
}
