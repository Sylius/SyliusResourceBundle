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

namespace Sylius\Resource\Tui;

use Sylius\Component\Grid\Tui\Draw;
use Sylius\Component\Grid\Tui\Event\FormSubmitEvent;
use Sylius\Component\Grid\Tui\Event\MenuSelectEvent;
use Sylius\Component\Grid\Tui\GridPageLoaderInterface;
use Sylius\Component\Grid\Tui\HtmlText;
use Sylius\Component\Grid\Tui\ObjectPropertiesInterface;
use Sylius\Component\Grid\Tui\Screen;
use Sylius\Component\Grid\Tui\Widget\FormWidget;
use Sylius\Component\Grid\Tui\Widget\GridWidget;
use Sylius\Component\Grid\Tui\Widget\MenuWidget;
use Sylius\Resource\Metadata\CreateOperationInterface;
use Sylius\Resource\Metadata\Operation;
use Symfony\Component\Tui\Ansi\ScreenBufferHtmlRenderer;
use Symfony\Component\Tui\Event\InputEvent;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Terminal\ScreenBuffer;
use Symfony\Component\Tui\Terminal\TerminalInterface;
use Symfony\Component\Tui\Terminal\VirtualTerminal;
use Symfony\Component\Tui\Tui;

/**
 * The resources in the terminal, a CRUD built on the widgets of the grid bundle: a menu of the resources,
 * the grid of the index of the opened one, the form of its create and update operations, and its delete
 * and its transitions, all written through the operations of the resource.
 *
 * @experimental
 */
final class ResourceBrowser implements ResourceBrowserInterface
{
    private const FOCUS_MENU = 'menu';

    private const FOCUS_MAIN = 'main';

    private const MODE_GRID = 'grid';

    private const MODE_FORM = 'form';

    private const MODE_CONFIRM = 'confirm';

    private const MODE_DETAIL = 'detail';

    private const SIDEBAR_MIN_WIDTH = 24;

    private const SIDEBAR_MAX_WIDTH = 36;

    private const MAIN_MIN_WIDTH = 10;

    /** @var array<string, CrudOperations> */
    private readonly array $resources;

    private ?CrudOperations $resource = null;

    private string $focus = self::FOCUS_MENU;

    private string $mode = self::MODE_GRID;

    /** The operation of the form, and the object it writes */
    private ?Operation $formOperation = null;

    private ?object $formData = null;

    /** Whether the delete waiting for its confirmation is the one of the rows ticked */
    private bool $bulk = false;

    /** The first line shown of the object of a row, and the number of lines shown at once */
    private int $detailOffset = 0;

    private int $detailHeight = 1;

    /** @var array{string, int}|null the last message and its color */
    private ?array $message = null;

    private readonly MenuWidget $menu;

    private readonly GridWidget $grid;

    private readonly FormWidget $form;

    private Tui $tui;

    private Screen $screen;

    private readonly Keybindings $keybindings;

    public function __construct(
        ResourceOperationsInterface $operations,
        private readonly ResourceWriterInterface $writer,
        GridPageLoaderInterface $gridPageLoader,
        private readonly ObjectPropertiesInterface $objectProperties,
    ) {
        $this->resources = $operations->getAll();
        $this->keybindings = new Keybindings();

        $items = [];

        foreach ($this->resources as $name => $resource) {
            $items[$name] = $resource->label;
        }

        // Two indexes with a label read with the name of their operation
        $counts = array_count_values($items);

        foreach ($items as $name => $label) {
            $items[$name] = $counts[$label] > 1 ? \sprintf('%s (%s)', $label, $name) : $label;
        }

        $this->grid = new GridWidget($gridPageLoader);
        $this->grid->onSelect(function (): void {
            $this->mode = self::MODE_DETAIL;
            $this->detailOffset = 0;
        });
        $this->grid->onRowChange(function (): void {
            $this->detailOffset = 0;
        });

        $this->form = (new FormWidget())->setFocused(true);
        $this->form->onSubmit(function (FormSubmitEvent $event): void {
            $this->submit($event->getValues());
        });
        $this->form->onCancel(function (): void {
            $this->closeForm();
        });

        $this->menu = (new MenuWidget($items))->setFocused(true);
        $this->menu->onSelect(function (MenuSelectEvent $event): void {
            $this->open($event->getValue());
        });
    }

    public function run(?string $resource = null, ?TerminalInterface $terminal = null): void
    {
        $this->start($terminal, $resource);
        $this->tui->run();
    }

    public function snapshot(int $columns, int $rows, ?string $resource = null, array $keys = [], bool $html = false): string
    {
        $terminal = new VirtualTerminal($columns, $rows);
        $this->start($terminal, $resource);

        foreach ($keys as $key) {
            $this->tui->handleInput($key);
        }

        $this->tui->requestRender(true);
        $this->tui->processRender();
        $screen = new ScreenBuffer($columns, $rows);
        $screen->write($terminal->getOutput());
        $this->tui->stop();

        return $html ? (new ScreenBufferHtmlRenderer())->convert($screen) : $screen->getScreen();
    }

    public function resolve(string $resource): ?string
    {
        if (isset($this->resources[$resource])) {
            return $resource;
        }

        foreach ($this->resources as $name => $operations) {
            if ($operations->alias === $resource) {
                return $name;
            }
        }

        return null;
    }

    private function start(?TerminalInterface $terminal, ?string $resource): void
    {
        $this->tui = null === $terminal ? new Tui(keybindings: $this->keybindings) : new Tui(terminal: $terminal, keybindings: $this->keybindings);
        $this->screen = new Screen($this->draw(...));
        $this->tui->add($this->screen);
        $this->tui->addListener(function (InputEvent $event): void {
            $event->stopPropagation();

            try {
                $this->input($event->getData());
            } catch (\Throwable $exception) {
                // An operation that fails must not close the terminal
                $this->message = [HtmlText::toLine('' === $exception->getMessage() ? $exception::class : $exception->getMessage()), Draw::RED];
            }

            $this->screen->invalidate();
            $this->tui->requestRender();
        });

        $name = null === $resource ? null : $this->resolve($resource);

        if (null !== $name) {
            $this->open($name);
        }
    }

    // Keys

    private function input(string $data): void
    {
        $parser = $this->keybindings->getParser();

        if ($parser->isKeyRelease($data)) {
            return;
        }

        $key = $parser->parse($data)['key'] ?? null;
        $text = '' !== $data && !preg_match('/[\x00-\x1F\x7F]/', $data) ? $data : $parser->decodePrintable($data);

        if ('ctrl+c' === $key) {
            $this->tui->stop();

            return;
        }

        $this->message = null;

        // The forms and the filters take every key, their letters being typed
        if (self::FOCUS_MENU === $this->focus && $this->menu->isFiltering()) {
            $this->menu->handleInput($data);

            return;
        }

        if (self::FOCUS_MAIN === $this->focus && self::MODE_FORM === $this->mode) {
            $this->form->handleInput($data);

            return;
        }

        if (self::FOCUS_MAIN === $this->focus && $this->grid->isFiltering()) {
            $this->grid->handleInput($data);

            return;
        }

        if (self::MODE_CONFIRM === $this->mode) {
            $bulk = $this->bulk;
            $this->bulk = false;
            $this->mode = self::MODE_GRID;

            if ('y' === $text) {
                $bulk ? $this->bulkDelete() : $this->delete();
            }

            return;
        }

        if ('q' === $text) {
            $this->tui->stop();

            return;
        }

        if ('tab' === $key || 'shift+tab' === $key) {
            $this->focus(self::FOCUS_MENU === $this->focus && null !== $this->resource ? self::FOCUS_MAIN : self::FOCUS_MENU);

            return;
        }

        if (self::FOCUS_MENU === $this->focus) {
            $this->menu->handleInput($data);

            return;
        }

        if (self::MODE_DETAIL === $this->mode) {
            match (true) {
                'up' === $key, 'down' === $key, 'k' === $text, 'j' === $text => $this->grid->handleInput($data),
                // scrollDetail() brings the offset back within the lines
                'page_down' === $key => $this->detailOffset += $this->detailHeight,
                'page_up' === $key => $this->detailOffset = max(0, $this->detailOffset - $this->detailHeight),
                'e' === $text => $this->openUpdate(),
                'escape' === $key, 'enter' === $key, 'space' === $key, ' ' === $text => $this->mode = self::MODE_GRID,
                default => null,
            };

            return;
        }

        // With rows ticked, the delete and the transitions run on all of them, through the bulk operations
        $ticked = [] !== $this->grid->getSelectedItems();
        $digit = null !== $text && 1 === preg_match('/^[1-9]$/', $text);

        match (true) {
            'escape' === $key && $ticked => $this->grid->clearSelection(),
            'escape' === $key => $this->focus(self::FOCUS_MENU),
            'c' === $text => $this->openCreate(),
            'e' === $text => $this->openUpdate(),
            'd' === $text && $ticked => $this->confirmBulkDelete(),
            'd' === $text => $this->confirmDelete(),
            $digit && $ticked => $this->bulkTransition((int) $text - 1),
            $digit => $this->transition((int) $text - 1),
            default => $this->grid->handleInput($data),
        };
    }

    // Actions

    private function open(string $name): void
    {
        $this->resource = $this->resources[$name] ?? null;

        if (null === $this->resource) {
            return;
        }

        $this->mode = self::MODE_GRID;
        $this->grid->setMultiSelect($this->resource->hasBulkOperations());
        $this->grid->open($this->resource->grid);
        $this->menu->setCurrent($name);
        $this->focus(self::FOCUS_MAIN);
    }

    private function focus(string $focus): void
    {
        $this->focus = $focus;
        $this->menu->setFocused(self::FOCUS_MENU === $focus);
        $this->grid->setFocused(self::FOCUS_MAIN === $focus);
    }

    private function openCreate(): void
    {
        $operation = $this->resource?->create;

        if (null === $operation) {
            $this->message = ['This resource has no create operation.', Draw::YELLOW];

            return;
        }

        // Without a factory, the form makes the object from its data class, as over HTTP
        $this->openForm($operation, $this->writer->create($operation), $this->title('sylius.ui.new'));
    }

    private function openUpdate(): void
    {
        $operation = $this->resource?->update;

        if (null === $operation) {
            $this->message = ['This resource has no update operation.', Draw::YELLOW];

            return;
        }

        $data = $this->load($operation);

        if (null === $data) {
            return;
        }

        $this->openForm($operation, $data, $this->title('sylius.ui.edit') . Draw::fg(' · ' . $this->describe(), Draw::GRAY));
    }

    private function openForm(Operation $operation, ?object $data, string $title): void
    {
        $form = $this->writer->getForm($operation, $data);
        $this->formOperation = $operation;
        $this->formData = $data;
        $this->form->setInputs($form->inputs, $title, $form->errors);
        $this->mode = self::MODE_FORM;
    }

    /**
     * @param array<string, string|list<string>> $values
     */
    private function submit(array $values): void
    {
        if (null === $this->formOperation) {
            return;
        }

        $form = $this->writer->submit($this->formOperation, $this->formData, $values);

        if (!$form->valid) {
            $this->form->setInputs($form->inputs, $this->form->getTitle(), $form->errors);
            $this->renewFormData($this->formOperation);

            return;
        }

        $this->message = [\sprintf('%s saved.', $this->resource?->singularLabel), Draw::GREEN];
        $this->formOperation = null;
        $this->formData = null;
        $this->mode = self::MODE_GRID;
        $this->grid->reload();
    }

    /**
     * The object of the next submit: over HTTP, each one starts from a new object or from the stored one.
     * After a write the database refused, the manager of the previous object is gone.
     */
    private function renewFormData(Operation $operation): void
    {
        if ($operation instanceof CreateOperationInterface) {
            $this->formData = $this->writer->create($operation);

            return;
        }

        $this->formData = $this->load($operation);

        if (null === $this->formData) {
            $this->closeForm();
        }
    }

    private function closeForm(): void
    {
        $this->formOperation = null;
        $this->formData = null;
        $this->mode = self::MODE_GRID;
        // The reload forgets the objects loaded, with the values an invalid form left on them
        $this->grid->reload();
    }

    private function confirmDelete(): void
    {
        if (null === $this->resource?->delete || null === $this->grid->getSelectedItem()) {
            $this->message = [null === $this->resource?->delete ? 'This resource has no delete operation.' : 'No row is selected.', Draw::YELLOW];

            return;
        }

        $this->mode = self::MODE_CONFIRM;
    }

    private function delete(): void
    {
        $operation = $this->resource?->delete;
        $data = null === $operation ? null : $this->load($operation);

        if (null === $operation || null === $data) {
            return;
        }

        $label = $this->describe();
        $error = $this->writer->process($operation, $data);
        $this->message = null === $error ? [\sprintf('%s deleted.', $label), Draw::GREEN] : [$error, Draw::RED];
        $this->grid->reload();
    }

    private function transition(int $index): void
    {
        $operation = $this->resource->transitions[$index] ?? null;
        $data = null === $operation ? null : $this->load($operation);

        if (null === $operation || null === $data) {
            return;
        }

        $label = $this->describe();

        if (CrudOperations::hasForm($operation)) {
            $this->openForm($operation, $data, ucfirst(CrudOperations::getTransitionName($operation)) . Draw::fg(' · ' . $label, Draw::GRAY));

            return;
        }

        $error = $this->writer->process($operation, $data);
        $this->message = null === $error
            ? [\sprintf('%s: %s applied.', $label, CrudOperations::getTransitionName($operation)), Draw::GREEN]
            : [$error, Draw::RED];
        $this->grid->reload();
    }

    private function confirmBulkDelete(): void
    {
        if (null === $this->resource?->bulkDelete) {
            $this->message = ['This resource has no bulk delete operation.', Draw::YELLOW];

            return;
        }

        $this->bulk = true;
        $this->mode = self::MODE_CONFIRM;
    }

    private function bulkDelete(): void
    {
        $operation = $this->resource?->bulkDelete;

        if (null === $operation) {
            return;
        }

        [$written, $error] = $this->writer->processMany($operation, $this->writer->loadMany($operation, $this->grid->getSelectedItems()));
        $this->message = null === $error ? [\sprintf('%s deleted.', ucfirst($this->count($written))), Draw::GREEN] : [$error, Draw::RED];
        $this->grid->reload();
    }

    /**
     * Applies a transition to the rows ticked, through the bulk operation of the same transition.
     */
    private function bulkTransition(int $index): void
    {
        $operation = $this->resource->bulkTransitions[$index] ?? null;

        if (null === $operation) {
            $this->message = ['This resource has no such bulk transition.', Draw::YELLOW];

            return;
        }

        $count = count($this->grid->getSelectedItems());
        $name = CrudOperations::getTransitionName($operation);
        [$applied, $error] = $this->writer->processMany($operation, $this->writer->loadMany($operation, $this->grid->getSelectedItems()));

        $this->message = match (true) {
            null !== $error => [$error, Draw::RED],
            0 === $applied => [\sprintf('The "%s" transition cannot be applied to the %s selected.', $name, $this->count($count)), Draw::RED],
            $applied < $count => [\sprintf('%s applied to %d of the %s selected.', $name, $applied, $this->count($count)), Draw::YELLOW],
            default => [\sprintf('%s applied to %s.', $name, $this->count($applied)), Draw::GREEN],
        };
        $this->grid->reload();
    }

    /**
     * A number of objects of the resource: "1 subscription", "3 subscriptions".
     */
    private function count(int $count): string
    {
        return \sprintf('%d %s', $count, mb_strtolower((string) (1 === $count ? $this->resource?->singularLabel : $this->resource?->label)));
    }

    /**
     * The title of a form, as the admin reads it: "New" and the name of one of the resource.
     */
    private function title(string $action): string
    {
        return \sprintf('%s %s', $this->writer->translate($action), mb_strtolower((string) $this->resource?->singularLabel));
    }

    /**
     * The object the operation works on, for the row under the cursor.
     */
    private function load(Operation $operation): ?object
    {
        $item = $this->grid->getSelectedItem();

        if (null === $item) {
            $this->message = ['No row is selected.', Draw::YELLOW];

            return null;
        }

        try {
            $data = $this->writer->load($operation, $item);
        } catch (\Throwable $exception) {
            $this->message = [HtmlText::toLine($exception->getMessage()), Draw::RED];

            return null;
        }

        if (null === $data) {
            $this->message = [\sprintf('The provider of "%s" found nothing for the row.', (string) $operation->getName()), Draw::RED];
        }

        return $data;
    }

    /**
     * The row under the cursor, as the text of its first column with one (an image has none).
     */
    private function describe(): string
    {
        foreach ($this->grid->getPage()->rows[$this->grid->getSelectedIndex()] ?? [] as $text) {
            if ('' !== $text) {
                return $text;
            }
        }

        return 'The row';
    }

    // Drawing

    /**
     * @return list<string>
     */
    private function draw(int $columns, int $rows): array
    {
        $bodyHeight = max(3, $rows - 2);
        $sidebarWidth = min(self::SIDEBAR_MAX_WIDTH, max(self::SIDEBAR_MIN_WIDTH, intdiv($columns, 4)));
        $mainWidth = $columns - $sidebarWidth - 1;
        $lines = [$this->drawHeader($columns)];

        if ($mainWidth >= self::MAIN_MIN_WIDTH) {
            array_push($lines, ...Draw::columns(
                [$this->drawMenu($sidebarWidth, $bodyHeight), $this->drawMain($mainWidth, $bodyHeight)],
                [$sidebarWidth, $mainWidth],
            ));
        } else {
            // Too narrow for both: the focused one alone
            $width = max(self::MAIN_MIN_WIDTH, $columns);
            array_push($lines, ...(self::FOCUS_MENU === $this->focus ? $this->drawMenu($width, $bodyHeight) : $this->drawMain($width, $bodyHeight)));
        }

        $lines[] = ' ' . Draw::fit($this->drawKeys(), max(0, $columns - 1));

        return array_map(static fn (string $line): string => Draw::cut($line, $columns), array_slice($lines, 0, $rows));
    }

    /**
     * @return list<string>
     */
    private function drawMenu(int $width, int $height): array
    {
        $menu = $this->menu->render(new RenderContext($width - 4, $height - 2));

        return Draw::box($menu, $width, $height, \sprintf('Resources %s', Draw::fg((string) $this->menu->count(), Draw::DIM)), self::FOCUS_MENU === $this->focus);
    }

    private function drawHeader(int $width): string
    {
        $left = Draw::badge('Sylius Resource', Draw::ACCENT);
        $page = $this->grid->getPage();

        if (null !== $this->resource) {
            $left .= ' ' . Draw::bold($this->resource->label) . Draw::fg(\sprintf(' · %s · %s', $this->resource->alias, $this->resource->grid), Draw::DIM);
        } else {
            $left .= Draw::fg(\sprintf(' %d resources', count($this->resources)), Draw::GRAY);
        }

        $right = match (true) {
            null !== $this->message => Draw::bold(Draw::fg($this->message[0], $this->message[1])),
            null !== $page && null === $page->error => Draw::fg(\sprintf('%d %s', $page->total, 1 === $page->total ? 'row' : 'rows'), Draw::GRAY),
            default => '',
        };

        return Draw::spread($left, $right . ' ', $width);
    }

    /**
     * @return list<string>
     */
    private function drawMain(int $width, int $height): array
    {
        $focused = self::FOCUS_MAIN === $this->focus;
        $inner = $width - 4;

        if (null === $this->resource) {
            $lines = ['', Draw::bold('Pick a resource on the left to manage it.'), '', Draw::keys($this->menu->getHelp())];

            return Draw::box($lines, $width, $height, 'Resources', $focused);
        }

        $title = $this->resource->label;

        if (self::MODE_FORM === $this->mode) {
            return Draw::box($this->form->render(new RenderContext($inner, $height - 2)), $width, $height, $title, $focused);
        }

        if (self::MODE_DETAIL === $this->mode && null !== $this->grid->getSelectedItem()) {
            $item = $this->grid->getSelectedItem();
            $lines = [Draw::fg(get_debug_type($item), Draw::GRAY), ''];
            array_push($lines, ...Draw::properties($this->objectProperties->toText($item), $inner));

            return Draw::box($this->scrollDetail($lines, $height - 2), $width, $height, $title . ' · ' . $this->describe(), $focused);
        }

        $lines = $this->grid->render(new RenderContext($inner, $height - 2));

        if (self::MODE_CONFIRM === $this->mode) {
            // The question takes the place of the status line of the grid
            $subject = $this->bulk ? $this->count(count($this->grid->getSelectedItems())) : $this->describe();
            array_pop($lines);
            $lines[] = Draw::bold(Draw::fg(\sprintf('Delete %s? y to confirm, any other key to cancel', $subject), Draw::YELLOW));
        }

        return Draw::box($lines, $width, $height, $title, $focused);
    }

    /**
     * The lines of the object that fit in the height, a last one saying which ones are shown when some do not.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private function scrollDetail(array $lines, int $height): array
    {
        $count = count($lines);

        if ($count <= $height) {
            $this->detailOffset = 0;

            return $lines;
        }

        $this->detailHeight = max(1, $height - 1);
        $this->detailOffset = min($this->detailOffset, $count - $this->detailHeight);
        $shown = array_slice($lines, $this->detailOffset, $this->detailHeight);
        $shown[] = Draw::fg(\sprintf('↕ lines %d–%d of %d', $this->detailOffset + 1, $this->detailOffset + count($shown), $count), Draw::DIM);

        return $shown;
    }

    private function drawKeys(): string
    {
        if (self::FOCUS_MENU === $this->focus) {
            return Draw::keys($this->menu->getHelp() + (null !== $this->resource ? ['tab' => 'data'] : []) + ['q' => 'quit']);
        }

        if (self::MODE_FORM === $this->mode) {
            return Draw::keys(['enter' => 'save'] + $this->form->getHelp());
        }

        if ($this->grid->isFiltering()) {
            return Draw::keys($this->grid->getHelp());
        }

        if (self::MODE_DETAIL === $this->mode) {
            return Draw::keys(['↑↓' => 'previous / next', 'pgup pgdn' => 'scroll', 'e' => 'edit', 'esc' => 'back', 'q' => 'quit']);
        }

        $ticked = count($this->grid->getSelectedItems());

        // With rows ticked, the keys run the bulk operations on them
        if ($ticked > 0) {
            $keys = null === $this->resource?->bulkDelete ? [] : ['d' => \sprintf('delete %d', $ticked)];

            foreach ($this->resource->bulkTransitions ?? [] as $index => $transition) {
                $keys[(string) ($index + 1)] = \sprintf('%s %d', CrudOperations::getTransitionName($transition), $ticked);
            }

            return Draw::keys($keys + ['space' => 'tick', 'a' => 'tick all', 'esc' => 'untick', 'q' => 'quit']);
        }

        $keys = [];

        if (null !== $this->resource?->create) {
            $keys['c'] = 'create';
        }

        if (null !== $this->resource?->update) {
            $keys['e'] = 'edit';
        }

        if (null !== $this->resource?->delete) {
            $keys['d'] = 'delete';
        }

        foreach ($this->resource->transitions ?? [] as $index => $transition) {
            $keys[(string) ($index + 1)] = CrudOperations::getTransitionName($transition);
        }

        return Draw::keys($keys + ['enter' => 'show'] + $this->grid->getHelp() + ['tab' => 'menu', 'q' => 'quit']);
    }
}
