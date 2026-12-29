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

namespace Sylius\Resource\Tests\Symfony\DependencyInjection\Driver\Doctrine;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Doctrine\ORM\EntityRepository;
use Sylius\Resource\Factory\Factory;
use Sylius\Resource\Metadata\Metadata;
use Sylius\Resource\Symfony\DependencyInjection\Driver\Doctrine\DoctrineORMDriver;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class DoctrineORMDriverTest extends TestCase
{
    #[Test]
    #[TestWith([EntityRepository::class])]
    #[TestWith(['Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\EntityRepository'])]
    public function it_gets_the_generic_repository_from_the_entity_manager(string $repositoryClass): void
    {
        $container = new ContainerBuilder();
        $metadata = Metadata::fromAliasAndConfiguration('app.book', [
            'driver' => 'doctrine/orm',
            'classes' => ['model' => \stdClass::class, 'repository' => $repositoryClass, 'factory' => Factory::class],
        ]);

        (new DoctrineORMDriver())->load($container, $metadata);

        $definition = $container->getDefinition('app.repository.book');
        self::assertSame(EntityRepository::class, $definition->getClass());
        self::assertSame([\stdClass::class], $definition->getArguments());
        self::assertIsArray($definition->getFactory());
        self::assertSame('getRepository', $definition->getFactory()[1]);
        self::assertTrue($container->has(EntityRepository::class . ' $bookRepository'));
    }
}
