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

namespace Sylius\Bundle\ResourceBundle\Tests\Bundle\EventListener;

use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Doctrine\ORM\EventListener\ORMRepositoryClassSubscriber;
use Sylius\Resource\Doctrine\ORM\ResourceLogEntryRepository;
use Sylius\Resource\Metadata\MetadataInterface;
use Sylius\Resource\Metadata\RegistryInterface;

final class ORMRepositoryClassSubscriberTest extends TestCase
{
    /** @var RegistryInterface&\PHPUnit\Framework\MockObject\MockObject */
    private RegistryInterface $registry;

    private ORMRepositoryClassSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->registry = $this->createMock(RegistryInterface::class);
        $this->subscriber = new ORMRepositoryClassSubscriber($this->registry);
    }

    public function testItImplementsEventSubscriberInterface(): void
    {
        $this->assertInstanceOf(EventSubscriber::class, $this->subscriber);
    }

    public function testItSubscribesToLoadClassMetadataEvent(): void
    {
        $this->assertSame([Events::loadClassMetadata], $this->subscriber->getSubscribedEvents());
    }

    public function testItSetsCustomRepositoryClassWhenConfigured(): void
    {
        $metadata = $this->createMock(MetadataInterface::class);
        $metadata
            ->expects($this->once())
            ->method('hasClass')
            ->with('repository')
            ->willReturn(true);
        $metadata
            ->expects($this->once())
            ->method('getClass')
            ->with('repository')
            ->willReturn('FooRepository');

        $this->registry
            ->expects($this->once())
            ->method('getByClass')
            ->with('Foo')
            ->willReturn($metadata);

        $classMetadata = $this->createMock(ClassMetadata::class);
        $classMetadata
            ->expects($this->once())
            ->method('getName')
            ->willReturn('Foo');
        $classMetadata
            ->expects($this->once())
            ->method('setCustomRepositoryClass')
            ->with('FooRepository');

        $event = $this->createMock(LoadClassMetadataEventArgs::class);
        $event
            ->expects($this->once())
            ->method('getClassMetadata')
            ->willReturn($classMetadata);

        $this->subscriber->loadClassMetadata($event);
    }

    public function testItSetsTheActualClassWhenTheRepositoryIsConfiguredWithAFormerName(): void
    {
        $metadata = $this->createMock(MetadataInterface::class);
        $metadata->method('hasClass')->with('repository')->willReturn(true);
        $metadata->method('getClass')->with('repository')->willReturn('Sylius\\Bundle\\ResourceBundle\\Doctrine\\ORM\\ResourceLogEntryRepository');
        $this->registry->method('getByClass')->with('Foo')->willReturn($metadata);

        $classMetadata = $this->createMock(ClassMetadata::class);
        $classMetadata->method('getName')->willReturn('Foo');
        $classMetadata
            ->expects($this->once())
            ->method('setCustomRepositoryClass')
            ->with(ResourceLogEntryRepository::class);

        $event = $this->createMock(LoadClassMetadataEventArgs::class);
        $event->method('getClassMetadata')->willReturn($classMetadata);

        $this->subscriber->loadClassMetadata($event);
    }

    public function testItDoesNotSetCustomRepositoryClassWhenNotConfigured(): void
    {
        $metadata = $this->createMock(MetadataInterface::class);
        $metadata
            ->expects($this->once())
            ->method('hasClass')
            ->with('repository')
            ->willReturn(false);

        $this->registry
            ->expects($this->once())
            ->method('getByClass')
            ->with('Foo')
            ->willReturn($metadata);

        $classMetadata = $this->createMock(ClassMetadata::class);
        $classMetadata
            ->expects($this->once())
            ->method('getName')
            ->willReturn('Foo');
        $classMetadata
            ->expects($this->never())
            ->method('setCustomRepositoryClass');

        $event = $this->createMock(LoadClassMetadataEventArgs::class);
        $event
            ->expects($this->once())
            ->method('getClassMetadata')
            ->willReturn($classMetadata);

        $this->subscriber->loadClassMetadata($event);
    }

    public function testItDoesNotSetCustomRepositoryClassWhenClassNotInRegistry(): void
    {
        $this->registry
            ->expects($this->once())
            ->method('getByClass')
            ->with('Foo')
            ->willThrowException(new \InvalidArgumentException());

        $classMetadata = $this->createMock(ClassMetadata::class);
        $classMetadata
            ->expects($this->once())
            ->method('getName')
            ->willReturn('Foo');
        $classMetadata
            ->expects($this->never())
            ->method('setCustomRepositoryClass');

        $event = $this->createMock(LoadClassMetadataEventArgs::class);
        $event
            ->expects($this->once())
            ->method('getClassMetadata')
            ->willReturn($classMetadata);

        $this->subscriber->loadClassMetadata($event);
    }
}
