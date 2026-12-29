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
use Doctrine\ORM\Configuration;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\AssociationMapping;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use Sylius\Resource\Doctrine\EventListener\AbstractDoctrineListener;
use Webmozart\Assert\Assert;

final class ORMMappedSuperClassSubscriber extends AbstractDoctrineListener implements EventSubscriber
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
        $metadata = $eventArgs->getClassMetadata();

        if (!$metadata->isMappedSuperclass) {
            $this->setAssociationMappings($metadata, $eventArgs->getEntityManager()->getConfiguration());
        } else {
            $this->unsetAssociationMappings($metadata);
        }
    }

    private function setAssociationMappings(ClassMetadata $metadata, Configuration $configuration): void
    {
        $class = $metadata->getName();
        if (!class_exists($class)) {
            return;
        }

        /** @psalm-suppress DeprecatedClass */
        $metadataDriver = $configuration->getMetadataDriverImpl();
        Assert::isInstanceOf($metadataDriver, MappingDriver::class);

        $parents = class_parents($class) ?: [];

        foreach ($parents as $parent) {
            if (false === in_array($parent, $metadataDriver->getAllClassNames(), true)) {
                continue;
            }

            $parentMetadata = new ClassMetadata(
                $parent,
                $configuration->getNamingStrategy(),
            );

            // Wakeup Reflection
            /** @psalm-suppress ArgumentTypeCoercion */
            $parentMetadata->wakeupReflection($this->getReflectionService());

            // Load Metadata
            $metadataDriver->loadMetadataForClass($parent, $parentMetadata);

            /** @psalm-suppress InvalidArgument */
            if (false === $this->isResource($parentMetadata)) {
                continue;
            }

            if ($parentMetadata->isMappedSuperclass) {
                /**
                 * @var AssociationMapping|array{type: int} $value
                 */
                foreach ($parentMetadata->getAssociationMappings() as $key => $value) {
                    $type = \is_array($value) ? $value['type'] : $value->type();
                    if ($this->isRelation($type) && !isset($metadata->associationMappings[$key])) {
                        if (\is_array($value)) {
                            $value['sourceEntity'] = $class;
                        } else {
                            /** @psalm-suppress UndefinedClass */
                            $value->sourceEntity = $class; /** @phpstan-ignore-line */
                        }

                        $metadata->associationMappings[$key] = $value; /** @phpstan-ignore-line */
                    }
                }
            }
        }
    }

    private function unsetAssociationMappings(ClassMetadata $metadata): void
    {
        /** @psalm-suppress InvalidArgument */
        if (false === $this->isResource($metadata)) {
            return;
        }

        /**
         * @var AssociationMapping|array{type: int} $value
         */
        foreach ($metadata->getAssociationMappings() as $key => $value) {
            $type = \is_array($value) ? $value['type'] : $value->type();
            if ($this->isRelation($type)) {
                unset($metadata->associationMappings[$key]);
            }
        }
    }

    private function isRelation(int $type): bool
    {
        return in_array(
            $type,
            [
                ClassMetadata::MANY_TO_MANY,
                ClassMetadata::ONE_TO_MANY,
                ClassMetadata::ONE_TO_ONE,
            ],
            true,
        );
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\EventListener\ORMMappedSuperClassSubscriber::class, false)) {
    class_alias(ORMMappedSuperClassSubscriber::class, \Sylius\Bundle\ResourceBundle\EventListener\ORMMappedSuperClassSubscriber::class);
}
