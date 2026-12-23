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

use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Symfony\Component\Tui\Tui;

// symfony/tui (which needs Symfony 8.1) and the terminal interface of the grid are optional: without them, the classes
// built on them are not analysed. PHPStan caches its container by the content of this file, not by its result: a cache
// directory for each case keeps a run without them from excluding these classes in the next run with them.
$hasTui = class_exists(Tui::class) && interface_exists(GridBrowserInterface::class);

return [
    'parameters' => [
        'tmpDir' => sys_get_temp_dir() . '/phpstan-sylius-resource' . ($hasTui ? '-tui' : ''),
    ] + ($hasTui ? [] : ['excludePaths' => ['analyseAndScan' => [
        __DIR__ . '/src/Bundle/Command/ResourceTuiCommand.php',
        __DIR__ . '/src/Component/src/Tui/*',
    ]]]),
];
