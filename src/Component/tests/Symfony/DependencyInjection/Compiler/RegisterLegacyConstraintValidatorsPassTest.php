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

namespace Sylius\Resource\Tests\Symfony\DependencyInjection\Compiler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyConstraintValidatorsPass;
use Sylius\Resource\Symfony\Validator\Constraints\Disabled;
use Sylius\Resource\Symfony\Validator\Constraints\Enabled;
use Sylius\Resource\Symfony\Validator\Constraints\UniqueWithinCollectionConstraint;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\ConstraintValidatorFactoryInterface;
use Symfony\Component\Validator\ContainerConstraintValidatorFactory;
use Symfony\Component\Validator\DependencyInjection\AddConstraintValidatorsPass;

final class RegisterLegacyConstraintValidatorsPassTest extends TestCase
{
    #[Test]
    #[TestWith([new Disabled(), 'DisabledValidator'])]
    #[TestWith([new Enabled(), 'EnabledValidator'])]
    #[TestWith([new UniqueWithinCollectionConstraint(), 'UniqueWithinCollectionConstraintValidator'])]
    public function it_finds_the_validators_registered_with_a_legacy_name(Constraint $constraint, string $validator): void
    {
        $container = new ContainerBuilder();
        $container->register('validator.validator_factory', ContainerConstraintValidatorFactory::class)->setArguments([null])->setPublic(true);
        $container->register('app.validator', CustomConstraintValidator::class)
            ->addTag('validator.constraint_validator', ['alias' => 'Sylius\\Bundle\\ResourceBundle\\Validator\\' . $validator])
        ;
        $container->addCompilerPass(new AddConstraintValidatorsPass());
        $container->addCompilerPass(new RegisterLegacyConstraintValidatorsPass());
        $container->compile();

        $factory = $container->get('validator.validator_factory');
        self::assertInstanceOf(ConstraintValidatorFactoryInterface::class, $factory);
        self::assertInstanceOf(CustomConstraintValidator::class, $factory->getInstance($constraint));
    }

    #[Test]
    public function it_does_nothing_without_the_validator(): void
    {
        $container = new ContainerBuilder();
        $ids = $container->getServiceIds();

        (new RegisterLegacyConstraintValidatorsPass())->process($container);

        self::assertSame($ids, $container->getServiceIds());
    }
}

final class CustomConstraintValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
    }
}
