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

namespace Sylius\Resource\Tests\Symfony;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Symfony\DependencyInjection\Compiler\RegisterLegacyFormExtensionPass;
use Sylius\Resource\Symfony\SyliusResourceBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;

final class SyliusResourceBundleTest extends TestCase
{
    /** @param class-string<BundleInterface> $class */
    #[Test]
    #[TestWith([SyliusResourceBundle::class])]
    #[TestWith(['Sylius\\Bundle\\ResourceBundle\\SyliusResourceBundle'])]
    public function it_can_be_registered_with_its_new_name_and_with_the_legacy_one(string $class): void
    {
        $bundle = new $class();

        self::assertSame('SyliusResourceBundle', $bundle->getName());
        self::assertSame('sylius_resource', $bundle->getContainerExtension()?->getAlias());
        self::assertFileExists($bundle->getPath() . '/config/services.php');
        self::assertFileExists($bundle->getPath() . '/config/validation/AbstractTranslation.xml');
        self::assertDirectoryExists($bundle->getPath() . '/translations');
        self::assertFileExists($bundle->getPath() . '/templates/forms.html.twig');
    }

    #[Test]
    public function it_registers_the_legacy_names_of_the_form_types(): void
    {
        $container = new ContainerBuilder();
        (new SyliusResourceBundle())->build($container);

        $passes = array_map(static fn (object $pass): string => $pass::class, $container->getCompilerPassConfig()->getBeforeOptimizationPasses());

        self::assertContains(RegisterLegacyFormExtensionPass::class, $passes);
    }
}
