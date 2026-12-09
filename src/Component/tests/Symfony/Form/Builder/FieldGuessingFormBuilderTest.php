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

namespace Sylius\Resource\Tests\Symfony\Form\Builder;

use PHPUnit\Framework\TestCase;
use Sylius\Resource\Doctrine\ORM\FieldGuesser\FieldGuesser;
use Sylius\Resource\FieldGuesser\LabelPropertyGuesser;
use Sylius\Resource\Metadata\Metadata;
use Sylius\Resource\Symfony\Form\Builder\DefaultFormBuilderInterface;
use Sylius\Resource\Symfony\Form\Builder\FieldGuessingFormBuilder;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Author;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Book;
use Sylius\Resource\Tests\Dummy\FieldGuesser\BookStatus;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Edition;
use Sylius\Resource\Tests\Dummy\FieldGuesser\SingleManagerRegistry;
use Sylius\Resource\Tests\Dummy\FieldGuesser\Tag;
use Symfony\Bridge\Doctrine\Form\DoctrineOrmExtension;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FieldGuessingFormBuilderTest extends TestCase
{
    public function testItIsADefaultFormBuilder(): void
    {
        self::assertInstanceOf(DefaultFormBuilderInterface::class, $this->createFormBuilder());
    }

    public function testItKeepsTheTypesGuessedBySymfonyForScalarFields(): void
    {
        $form = $this->createForm();

        self::assertField($form, 'title', TextType::class, ['required' => true]);
        self::assertSame(255, $form->get('title')->getConfig()->getOption('attr')['maxlength'] ?? null);
        self::assertField($form, 'summary', TextareaType::class, ['required' => false]);
        self::assertField($form, 'pageCount', IntegerType::class, ['required' => true]);
        self::assertField($form, 'price', NumberType::class, ['input' => 'string']);
        self::assertField($form, 'rating', NumberType::class, ['required' => false]);
        self::assertField($form, 'available', CheckboxType::class, ['required' => false]);
    }

    public function testItUsesSingleTextWidgetsForDates(): void
    {
        $form = $this->createForm();

        self::assertField($form, 'publishedAt', DateTimeType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable', 'required' => false]);
        self::assertField($form, 'releasedOn', DateType::class, ['widget' => 'single_text', 'input' => 'datetime', 'required' => true]);
        self::assertField($form, 'readingTime', TimeType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable']);
    }

    public function testItUsesEnumTypeForEnums(): void
    {
        $form = $this->createForm();

        self::assertField($form, 'status', EnumType::class, ['class' => BookStatus::class, 'required' => true]);
        self::assertField($form, 'previousStatus', EnumType::class, ['class' => BookStatus::class, 'required' => false]);
    }

    public function testItSkipsNotEditableFields(): void
    {
        $form = $this->createForm();

        foreach (['id', 'metadata', 'keywords', 'createdAt', 'reviews'] as $name) {
            self::assertFalse($form->has($name), $name);
        }
    }

    public function testItBuildsEmbeddedForms(): void
    {
        $form = $this->createForm();

        self::assertField($form, 'publication', FormType::class);
        self::assertField($form->get('publication'), 'place', TextType::class);
        self::assertField($form->get('publication'), 'date', DateType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable']);
    }

    public function testItGuessesRelationChoiceLabels(): void
    {
        $form = $this->createForm();

        self::assertField($form, 'author', EntityType::class, ['choice_label' => 'name', 'multiple' => false, 'required' => true]);
        self::assertField($form, 'country', EntityType::class, ['choice_label' => 'name', 'required' => false]);
        self::assertField($form, 'tags', EntityType::class, ['multiple' => true]);
        self::assertField($form, 'categories', EntityType::class, ['multiple' => true]);
        // Uses __toString()
        self::assertIsNotString($form->get('categories')->getConfig()->getOption('choice_label'));
    }

    public function testItFallsBackOnTheIdentifierForRelationChoiceLabels(): void
    {
        $managerRegistry = new SingleManagerRegistry();
        $entityManager = $managerRegistry->getEntityManager();
        $tag = new Tag();
        $entityManager->persist($tag);
        $entityManager->persist(new Edition('0193a1b2-uuid'));
        $entityManager->flush();

        $view = $this->createForm(managerRegistry: $managerRegistry)->createView();

        self::assertSame([(string) $tag->id], array_map(static fn (ChoiceView $choice): string => (string) $choice->label, array_values($view['tags']->vars['choices'])));
        self::assertSame(['0193a1b2-uuid'], array_map(static fn (ChoiceView $choice): string => (string) $choice->label, array_values($view['edition']->vars['choices'])));
    }

    public function testItUsesTranslationKeysAsLabelsWhenTheyExist(): void
    {
        $translator = new Translator('fr');
        $translator->setFallbackLocales(['en']);
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['app.form.book.title' => 'Titre', 'app.ui.page_count' => 'Pages'], 'fr');
        $translator->addResource('array', ['app.ui.place' => 'Place'], 'en');

        $form = $this->createForm($translator);

        self::assertSame('app.form.book.title', $form->get('title')->getConfig()->getOption('label'));
        self::assertSame('app.ui.page_count', $form->get('pageCount')->getConfig()->getOption('label'));
        self::assertSame('app.ui.place', $form->get('publication')->get('place')->getConfig()->getOption('label'), 'fallback locale');
        // No translation key: the form theme humanizes the field name ("Published at")
        self::assertNull($form->get('publishedAt')->getConfig()->getOption('label'));
        self::assertSame('app.form.book.title', $form->createView()['title']->vars['label']);
    }

    public function testItSubmitsTheGuessedFields(): void
    {
        $managerRegistry = new SingleManagerRegistry();
        $author = new Author();
        $managerRegistry->getEntityManager()->persist($author);
        $managerRegistry->getEntityManager()->flush();

        $book = new Book();
        $form = $this->createForm(managerRegistry: $managerRegistry, book: $book);
        $form->submit([
            'title' => 'Dune',
            'pageCount' => '412',
            'price' => '9.99',
            'available' => '1',
            'publishedAt' => '1965-08-01T10:00',
            'releasedOn' => '1965-08-01',
            'status' => 'published',
            'publication' => ['place' => 'Philadelphia'],
            'author' => (string) $author->getId(),
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertSame('Dune', $book->title);
        self::assertSame(412, $book->pageCount);
        self::assertSame('9.99', $book->price);
        self::assertTrue($book->available);
        self::assertEquals(new \DateTimeImmutable('1965-08-01 10:00'), $book->publishedAt);
        self::assertSame(BookStatus::Published, $book->status);
        self::assertNull($book->previousStatus);
        self::assertSame('Philadelphia', $book->publication->place);
        self::assertSame($author, $book->author);
    }

    private function createFormBuilder(?TranslatorInterface $translator = null): FieldGuessingFormBuilder
    {
        return new FieldGuessingFormBuilder(new FieldGuesser(new SingleManagerRegistry()), new LabelPropertyGuesser(), $translator);
    }

    private function createForm(
        ?TranslatorInterface $translator = null,
        ?SingleManagerRegistry $managerRegistry = null,
        ?Book $book = null,
    ): FormInterface {
        $managerRegistry ??= new SingleManagerRegistry();

        $formBuilder = Forms::createFormFactoryBuilder()
            ->addExtension(new DoctrineOrmExtension($managerRegistry))
            ->getFormFactory()
            ->createBuilder(FormType::class, $book ?? new Book(), ['data_class' => Book::class])
        ;

        (new FieldGuessingFormBuilder(new FieldGuesser($managerRegistry), new LabelPropertyGuesser(), $translator))->build(
            Metadata::fromAliasAndConfiguration('app.book', ['driver' => 'doctrine/orm', 'classes' => ['model' => Book::class]]),
            $formBuilder,
            [],
        );

        return $formBuilder->getForm();
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function assertField(FormInterface $form, string $name, string $type, array $options = []): void
    {
        self::assertTrue($form->has($name), sprintf('Field "%s" exists', $name));

        $config = $form->get($name)->getConfig();

        self::assertSame($type, $config->getType()->getInnerType()::class, $name);

        foreach ($options as $option => $value) {
            self::assertSame($value, $config->getOption($option), sprintf('%s option "%s"', $name, $option));
        }
    }
}
