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

namespace Sylius\Resource\Symfony\Form\Extension;

use Symfony\Component\Form\FormExtensionInterface;
use Symfony\Component\Form\FormTypeExtensionInterface;
use Symfony\Component\Form\FormTypeGuesserInterface;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Finds the form types from their former "Sylius\Bundle\ResourceBundle" names, and the type extensions registered for these names:
 * the form component matches them by the name written in the code, which class aliases do not resolve.
 *
 * Will be removed in 2.0, with the "Sylius\Bundle\ResourceBundle" aliases.
 *
 * @internal
 */
final class LegacyFormExtension implements FormExtensionInterface
{
    private const NAMESPACE = 'Sylius\\Resource\\Symfony\\Form\\Type\\';

    private const LEGACY_NAMESPACE = 'Sylius\\Bundle\\ResourceBundle\\Form\\Type\\';

    public function __construct(private readonly FormExtensionInterface $extension)
    {
    }

    public function getType(string $name): FormTypeInterface
    {
        return $this->extension->getType($this->getOtherName($name) ?? $name);
    }

    public function hasType(string $name): bool
    {
        $otherName = $this->getOtherName($name);

        return null !== $otherName && $this->extension->hasType($otherName);
    }

    /** @return FormTypeExtensionInterface[] */
    public function getTypeExtensions(string $name): array
    {
        $legacyName = $this->rename($name, self::NAMESPACE, self::LEGACY_NAMESPACE);

        if (null === $legacyName) {
            return [];
        }

        // The form registry already applies the extensions registered with the new name, some of them may declare both
        $extensions = $this->extension->getTypeExtensions($name);

        return array_values(array_filter(
            $this->extension->getTypeExtensions($legacyName),
            static fn (FormTypeExtensionInterface $extension): bool => !in_array($extension, $extensions, true),
        ));
    }

    public function hasTypeExtensions(string $name): bool
    {
        $legacyName = $this->rename($name, self::NAMESPACE, self::LEGACY_NAMESPACE);

        return null !== $legacyName && $this->extension->hasTypeExtensions($legacyName);
    }

    public function getTypeGuesser(): ?FormTypeGuesserInterface
    {
        return null;
    }

    /**
     * The type is registered with its former name when the application configures the class of its service with this name.
     */
    private function getOtherName(string $name): ?string
    {
        return $this->rename($name, self::LEGACY_NAMESPACE, self::NAMESPACE) ?? $this->rename($name, self::NAMESPACE, self::LEGACY_NAMESPACE);
    }

    private function rename(string $name, string $from, string $to): ?string
    {
        return str_starts_with($name, $from) ? $to . substr($name, \strlen($from)) : null;
    }
}
