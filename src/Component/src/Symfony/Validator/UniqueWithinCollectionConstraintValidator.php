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

namespace Sylius\Resource\Symfony\Validator;

use Sylius\Resource\Symfony\Validator\Constraints\UniqueWithinCollectionConstraint;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Webmozart\Assert\Assert;

final class UniqueWithinCollectionConstraintValidator extends ConstraintValidator
{
    /** @param iterable $value */
    public function validate(mixed $value, Constraint $constraint): void
    {
        Assert::isInstanceOf($constraint, UniqueWithinCollectionConstraint::class);

        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $collectionOfEntitiesCodes = [];

        foreach ($value as $key => $entity) {
            /** @var int|string|null $checkingAttribute */
            $checkingAttribute = $propertyAccessor->getValue($entity, $constraint->attributePath);

            if (null === $checkingAttribute) {
                continue;
            }

            if (!array_key_exists($checkingAttribute, $collectionOfEntitiesCodes)) {
                $collectionOfEntitiesCodes[$checkingAttribute] = $key;

                continue;
            }

            $this->context
                ->buildViolation($constraint->message)
                ->atPath(sprintf('[%d].%s', $key, $constraint->attributePath))
                ->addViolation()
            ;

            if (false !== $collectionOfEntitiesCodes[$checkingAttribute]) {
                $this->context
                    ->buildViolation($constraint->message)
                    ->atPath(sprintf('[%d].%s', $collectionOfEntitiesCodes[$checkingAttribute], $constraint->attributePath))
                    ->addViolation()
                ;

                $collectionOfEntitiesCodes[$checkingAttribute] = false;
            }
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Validator\UniqueWithinCollectionConstraintValidator::class, false)) {
    class_alias(UniqueWithinCollectionConstraintValidator::class, \Sylius\Bundle\ResourceBundle\Validator\UniqueWithinCollectionConstraintValidator::class);
}
