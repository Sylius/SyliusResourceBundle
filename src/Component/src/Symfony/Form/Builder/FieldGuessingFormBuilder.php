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

namespace Sylius\Resource\Symfony\Form\Builder;

use Sylius\Resource\FieldGuesser\FieldGuesserInterface;
use Sylius\Resource\FieldGuesser\GuessedField;
use Sylius\Resource\FieldGuesser\GuessedFieldType;
use Sylius\Resource\FieldGuesser\LabelPropertyGuesserInterface;
use Sylius\Resource\Metadata\MetadataInterface;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormTypeInterface;
use function Symfony\Component\String\u;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Builds the default resource form from the fields guessed for the model class.
 *
 * Scalar fields keep the form type guessed by Symfony (Doctrine and validator guessers),
 * which already maps text to textarea, boolean to a non-required checkbox, numbers, etc.,
 * and also guesses the "required" and "maxlength" options. This builder only fixes
 * what is not guessed well: single text date widgets, enums, relation choice labels,
 * skipped inverse-side relations and labels from translation keys.
 *
 * @experimental
 */
final class FieldGuessingFormBuilder implements DefaultFormBuilderInterface
{
    /** Fields usually set automatically (e.g. timestampable) */
    public const EXCLUDED_FIELDS = ['createdAt', 'updatedAt'];

    public function __construct(
        private readonly FieldGuesserInterface $fieldGuesser,
        private readonly LabelPropertyGuesserInterface $labelPropertyGuesser,
        private readonly ?TranslatorInterface $translator = null,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function build(MetadataInterface $metadata, FormBuilderInterface $formBuilder, array $options): void
    {
        /** @var class-string $class */
        $class = $metadata->getClass('model');

        $this->buildFields($metadata, $this->fieldGuesser->guess($class), $formBuilder, true);
    }

    /**
     * @param list<GuessedField> $fields
     */
    private function buildFields(MetadataInterface $metadata, array $fields, FormBuilderInterface $formBuilder, bool $root): void
    {
        foreach ($fields as $field) {
            if (\in_array($field->name, self::EXCLUDED_FIELDS, true)) {
                continue;
            }

            $label = $this->guessLabel($metadata, $field->name, $root);

            if (GuessedFieldType::Embedded === $field->type) {
                $embeddedFormBuilder = $formBuilder->create($field->name, FormType::class, array_filter([
                    'data_class' => $field->targetClass,
                    'label' => $label,
                ]));

                $this->buildFields($metadata, $field->fields, $embeddedFormBuilder, false);

                $formBuilder->add($embeddedFormBuilder);

                continue;
            }

            $typeAndOptions = $this->guessTypeAndOptions($field);

            if (null === $typeAndOptions) {
                continue;
            }

            [$type, $fieldOptions] = $typeAndOptions;

            if (null !== $label) {
                $fieldOptions['label'] = $label;
            }

            $formBuilder->add($field->name, $type, $fieldOptions);
        }
    }

    /**
     * @return array{0: class-string<FormTypeInterface>|null, 1: array<string, mixed>}|null
     */
    private function guessTypeAndOptions(GuessedField $field): ?array
    {
        return match ($field->type) {
            GuessedFieldType::DateTime,
            GuessedFieldType::Date,
            GuessedFieldType::Time => [null, ['widget' => 'single_text']],
            GuessedFieldType::Enum => [EnumType::class, [
                'class' => $field->enumClass,
                'required' => !$field->nullable,
            ]],
            // Relations not persisted from this side (one-to-many, "mappedBy" side) would be silently ignored on submit
            GuessedFieldType::Relation,
            GuessedFieldType::RelationCollection => $field->inverseSide ? null : [null, $this->getRelationOptions($field)],
            default => [null, []],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function getRelationOptions(GuessedField $field): array
    {
        if (null === $field->targetClass) {
            return [];
        }

        $choiceLabel = $this->labelPropertyGuesser->guess($field->targetClass);

        if (null !== $choiceLabel) {
            return ['choice_label' => $choiceLabel];
        }

        if (method_exists($field->targetClass, '__toString')) {
            return [];
        }

        // The choice value is the identifier of the related object, whatever its property name (id, uuid, code...)
        return ['choice_label' => static fn (object $choice, int|string $key, string $value): string => $value];
    }

    /**
     * Returns the first existing translation key among "<app>.form.<resource>.<field>" (root fields only)
     * and "<app>.ui.<field>", or null to keep the label humanized from the field name by Symfony.
     */
    private function guessLabel(MetadataInterface $metadata, string $fieldName, bool $root): ?string
    {
        if (!$this->translator instanceof TranslatorBagInterface) {
            return null;
        }

        $field = u($fieldName)->snake()->toString();
        $keys = [sprintf('%s.ui.%s', $metadata->getApplicationName(), $field)];

        if ($root) {
            array_unshift($keys, sprintf('%s.form.%s.%s', $metadata->getApplicationName(), $metadata->getName(), $field));
        }

        $catalogue = $this->translator->getCatalogue();

        foreach ($keys as $key) {
            if ($catalogue->has($key)) {
                return $key;
            }
        }

        return null;
    }
}
