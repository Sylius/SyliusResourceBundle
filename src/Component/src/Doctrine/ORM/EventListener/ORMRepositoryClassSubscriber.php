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

namespace Sylius\Resource\Doctrine\ORM\EventListener;

use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;
use Sylius\Resource\Doctrine\EventListener\AbstractDoctrineListener;

final class ORMRepositoryClassSubscriber extends AbstractDoctrineListener implements EventSubscriber
{
    /**
     * @deprecated since version 1.10, It will be removed in 2.0.
     */
    public function getSubscribedEvents(): array
    {
        return [
            Events::loadClassMetadata,
        ];
    }

    public function loadClassMetadata(LoadClassMetadataEventArgs $eventArgs): void
    {
        $this->setCustomRepositoryClass($eventArgs->getClassMetadata());
    }

    private function setCustomRepositoryClass(ClassMetadata $metadata): void
    {
        try {
            $resourceMetadata = $this->resourceRegistry->getByClass($metadata->getName());
        } catch (\InvalidArgumentException $exception) {
            return;
        }

        if ($resourceMetadata->hasClass('repository')) {
            /** @psalm-var class-string<EntityRepository>|null $repository */
            $repository = $resourceMetadata->getClass('repository');
            // The class may be configured with a former name, which is an alias: Doctrine finds the repository services by their actual class
            if (null !== $repository && class_exists($repository)) {
                $repository = (new \ReflectionClass($repository))->getName();
            }

            $metadata->setCustomRepositoryClass($repository);
        }
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\EventListener\ORMRepositoryClassSubscriber::class, false)) {
    class_alias(ORMRepositoryClassSubscriber::class, \Sylius\Bundle\ResourceBundle\EventListener\ORMRepositoryClassSubscriber::class);
}
