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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The classes of the bundle that moved to the "Sylius\Resource" namespace keep their former name until 2.0.
 */
final class LegacyBundleNamesTest extends TestCase
{
    #[Test]
    #[DataProvider('provideLegacyNames')]
    public function it_resolves_the_legacy_name_to_the_new_type(string $legacyName, string $name): void
    {
        self::assertTrue(self::typeExists($legacyName), $legacyName);
        self::assertSame($name, (new \ReflectionClass($legacyName))->getName());
        self::assertFileExists(\dirname(__DIR__, 3) . '/Bundle/' . str_replace('\\', '/', substr($legacyName, \strlen('Sylius\\Bundle\\ResourceBundle\\'))) . '.php');
    }

    /**
     * Reads the legacy names from the class_alias() calls of the new types.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function provideLegacyNames(): iterable
    {
        $directory = \dirname(__DIR__, 2) . '/src';

        /** @var \SplFileInfo $file */
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            preg_match_all('#class_alias\(\w+::class, \\\\(Sylius\\\\Bundle\\\\ResourceBundle\\\\[\w\\\\]+)::class\)#', (string) file_get_contents($file->getPathname()), $matches);

            foreach ($matches[1] as $legacyName) {
                yield $legacyName => [$legacyName, 'Sylius\\Resource\\' . str_replace('/', '\\', substr($file->getPathname(), \strlen($directory) + 1, -4))];
            }
        }
    }

    private static function typeExists(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name) || enum_exists($name);
    }
}
