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

use Sylius\Resource\Model\ToggleableInterface;
use Sylius\Resource\Symfony\Validator\Constraints\Enabled;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Webmozart\Assert\Assert;

final class EnabledValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        Assert::isInstanceOf($constraint, Enabled::class);

        if (null === $value) {
            return;
        }

        if (!$value instanceof ToggleableInterface) {
            throw new \InvalidArgumentException(sprintf(
                '"%s" validates "%s" instances only',
                __CLASS__,
                ToggleableInterface::class,
            ));
        }

        if (!$value->isEnabled()) {
            $this->context->addViolation($constraint->message);
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\Validator\EnabledValidator::class, false)) {
    class_alias(EnabledValidator::class, \Sylius\Bundle\ResourceBundle\Validator\EnabledValidator::class);
}
