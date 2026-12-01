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

namespace Sylius\Resource\Tests\Context\Option;

use PHPUnit\Framework\TestCase;
use Sylius\Resource\Context\Option\VariablesOption;

final class VariablesOptionTest extends TestCase
{
    /** @test */
    public function it_is_created_from_the_route_parameters_without_the_route_defaults(): void
    {
        $option = VariablesOption::fromRouteParameters([
            'conferenceId' => '3',
            '_sylius' => ['resource_class' => 'App\Resource'],
            '_locale' => 'en',
        ]);

        $this->assertSame(['conferenceId' => '3'], $option->variables());
    }
}
