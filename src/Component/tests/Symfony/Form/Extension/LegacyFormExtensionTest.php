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

namespace Sylius\Resource\Tests\Symfony\Form\Extension;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyFormExtensionPass;
use Sylius\Resource\Symfony\Form\Type\FixedCollectionType;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\DependencyInjection\FormPass;
use Symfony\Component\Form\Extension\DependencyInjection\DependencyInjectionExtension;
use Symfony\Component\Form\FormRegistry;
use Symfony\Component\Form\FormRegistryInterface;
use Symfony\Component\Form\ResolvedFormTypeFactory;

final class LegacyFormExtensionTest extends TestCase
{
    private const LEGACY_NAME = 'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\FixedCollectionType';

    #[Test]
    public function it_applies_the_type_extensions_registered_with_the_legacy_name_and_with_the_new_one(): void
    {
        $registry = $this->createRegistry();

        foreach ([FixedCollectionType::class, self::LEGACY_NAME] as $name) {
            $extensions = array_map(static fn (object $extension): string => $extension::class, $registry->getType($name)->getTypeExtensions());

            self::assertSame([NewNameTypeExtension::class, BothNamesTypeExtension::class, LegacyNameTypeExtension::class], $extensions);
        }
    }

    #[Test]
    public function it_finds_the_type_service_from_its_legacy_name(): void
    {
        $registry = $this->createRegistry();

        self::assertSame(
            $registry->getType(FixedCollectionType::class)->getInnerType(),
            $registry->getType(self::LEGACY_NAME)->getInnerType(),
        );
    }

    #[Test]
    #[TestWith([FixedCollectionType::class])]
    #[TestWith([self::LEGACY_NAME])]
    public function it_finds_the_type_service_registered_with_its_legacy_name(string $name): void
    {
        $registry = $this->createRegistry(self::LEGACY_NAME);

        self::assertSame(
            $registry->getType(self::LEGACY_NAME)->getInnerType(),
            $registry->getType($name)->getInnerType(),
        );
    }

    #[Test]
    public function it_does_nothing_without_the_form_services(): void
    {
        $container = new ContainerBuilder();
        (new RegisterLegacyFormExtensionPass())->process($container);

        self::assertFalse($container->has('sylius_resource.form.extension.legacy'));
    }

    private function createRegistry(string $typeClass = FixedCollectionType::class): FormRegistryInterface
    {
        $container = new ContainerBuilder();
        $container->register('form.extension', DependencyInjectionExtension::class)->setArguments([null, [], []]);
        $container->register('form.registry', FormRegistry::class)
            ->setArguments([[new Reference('form.extension')], new ResolvedFormTypeFactory()])
            ->setPublic(true)
        ;
        $container->register('fixed_collection', $typeClass)->addTag('form.type');
        $container->register(NewNameTypeExtension::class, NewNameTypeExtension::class)->addTag('form.type_extension');
        $container->register(BothNamesTypeExtension::class, BothNamesTypeExtension::class)->addTag('form.type_extension');
        $container->register(LegacyNameTypeExtension::class, LegacyNameTypeExtension::class)->addTag('form.type_extension');
        $container->addCompilerPass(new FormPass());
        $container->addCompilerPass(new RegisterLegacyFormExtensionPass());
        $container->compile();

        $registry = $container->get('form.registry');
        self::assertInstanceOf(FormRegistryInterface::class, $registry);

        return $registry;
    }
}

final class NewNameTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        yield FixedCollectionType::class;
    }
}

final class BothNamesTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        yield FixedCollectionType::class;
        yield 'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\FixedCollectionType';
    }
}

final class LegacyNameTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        yield 'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\FixedCollectionType';
    }
}
