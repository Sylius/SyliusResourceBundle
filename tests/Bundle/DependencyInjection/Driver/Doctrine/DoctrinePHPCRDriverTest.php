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

namespace Sylius\Bundle\ResourceBundle\Tests\DependencyInjection\Driver\Doctrine;

use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\DependencyInjection\Driver\Doctrine\DoctrinePHPCRDriver;
use Sylius\Bundle\ResourceBundle\Doctrine\ODM\PHPCR\DocumentRepository;
use Sylius\Resource\Metadata\Metadata;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class DoctrinePHPCRDriverTest extends TestCase
{
    public function testItUsesTheDefaultRepositoryClassWhenTheResourceHasNone(): void
    {
        $container = new ContainerBuilder();
        (new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../../../../src/Bundle/Resources/config')))
            ->load('services/integrations/doctrine/phpcr-odm.php')
        ;

        (new DoctrinePHPCRDriver())->load($container, Metadata::fromAliasAndConfiguration('app.book', [
            'driver' => 'doctrine/phpcr-odm',
            'classes' => ['model' => \stdClass::class],
        ]));

        self::assertSame(
            DocumentRepository::class,
            $container->getParameterBag()->resolveValue($container->getDefinition('app.repository.book')->getClass()),
        );
    }
}
