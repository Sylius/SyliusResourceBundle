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

namespace Sylius\Resource\Doctrine\ORM\Form\Builder;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Sylius\Resource\Metadata\MetadataInterface;
use Sylius\Resource\Symfony\Form\Builder\DefaultFormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Webmozart\Assert\Assert;

class DefaultFormBuilder implements DefaultFormBuilderInterface
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function build(MetadataInterface $metadata, FormBuilderInterface $formBuilder, array $options): void
    {
        $classMetadata = $this->entityManager->getClassMetadata($metadata->getClass('model'));

        if (1 < count($classMetadata->identifier)) {
            throw new \RuntimeException('The default form factory does not support entity classes with multiple primary keys.');
        }

        $this->doBuild($classMetadata, $formBuilder);
    }

    private function doBuild(ClassMetadata $classMetadata, FormBuilderInterface $formBuilder): void
    {
        $fields = $classMetadata->fieldNames;

        if (!$classMetadata->isIdentifierNatural()) {
            $fields = array_diff($fields, $classMetadata->identifier);
        }

        foreach ($fields as $fieldName) {
            $options = [];

            // Skip fields coming from embeddables
            if (strpos($fieldName, '.') !== false) {
                continue;
            }

            if (in_array($fieldName, ['createdAt', 'updatedAt'], true)) {
                continue;
            }

            // Symfony does not guess enum types: without it, the field cannot be rendered nor submitted
            $enumClass = $classMetadata->fieldMappings[$fieldName]['enumType'] ?? null;

            if (null !== $enumClass) {
                $formBuilder->add($fieldName, EnumType::class, [
                    'class' => $enumClass,
                    'required' => !$classMetadata->isNullable($fieldName),
                ]);

                continue;
            }

            if (Types::DATETIME_MUTABLE === $classMetadata->getTypeOfField($fieldName)) {
                $options = ['widget' => 'single_text'];
            }

            $formBuilder->add($fieldName, null, $options);
        }

        foreach ($classMetadata->embeddedClasses as $fieldName => $embeddedMapping) {
            $nestedFormBuilder = $formBuilder->create($fieldName, null, ['data_class' => $embeddedMapping['class'], 'compound' => true]);

            Assert::stringNotEmpty($embeddedMapping['class']);

            $this->doBuild($this->entityManager->getClassMetadata($embeddedMapping['class']), $nestedFormBuilder);

            $formBuilder->add($nestedFormBuilder);
        }

        foreach ($classMetadata->getAssociationMappings() as $fieldName => $associationMapping) {
            if (ClassMetadata::ONE_TO_MANY !== $associationMapping['type']) {
                $formBuilder->add($fieldName, null, ['choice_label' => 'id']);
            }
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Doctrine\ORM\Form\Builder\DefaultFormBuilder::class, false)) {
    class_alias(DefaultFormBuilder::class, \Sylius\Bundle\ResourceBundle\Doctrine\ORM\Form\Builder\DefaultFormBuilder::class);
}
