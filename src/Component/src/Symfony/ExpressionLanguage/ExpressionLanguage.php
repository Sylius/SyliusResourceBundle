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

namespace Sylius\Resource\Symfony\ExpressionLanguage;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\ExpressionLanguage as BaseExpressionLanguage;
use Symfony\Component\ExpressionLanguage\ParserCache\ParserCacheAdapter;
use Symfony\Component\ExpressionLanguage\ParserCache\ParserCacheInterface;

final class ExpressionLanguage extends BaseExpressionLanguage
{
    /**
     * @param mixed $cache
     */
    public function __construct($cache = null, array $providers = [])
    {
        if (null !== $cache) {
            if ($cache instanceof ParserCacheInterface) {
                trigger_deprecation(
                    'sylius/resource-bundle',
                    '1.2',
                    'Passing an instance of "%s" as the first constructor argument of "%s" is deprecated. Pass an instance of "%s" instead.',
                    ParserCacheInterface::class,
                    self::class,
                    CacheItemPoolInterface::class,
                );

                /** @var CacheItemPoolInterface $cache */
                $cache = new ParserCacheAdapter($cache);
            } elseif (!$cache instanceof CacheItemPoolInterface) {
                throw new \InvalidArgumentException(sprintf('Cache argument has to implement %s.', CacheItemPoolInterface::class));
            }
        }

        array_unshift($providers, new NotNullExpressionFunctionProvider());

        parent::__construct($cache, $providers);
    }
}

if (!class_exists(\Sylius\Bundle\ResourceBundle\ExpressionLanguage\ExpressionLanguage::class, false)) {
    class_alias(ExpressionLanguage::class, \Sylius\Bundle\ResourceBundle\ExpressionLanguage\ExpressionLanguage::class);
}
