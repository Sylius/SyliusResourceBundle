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

namespace Sylius\Bundle\ResourceBundle\Grid\Renderer;

use Sylius\Bundle\ResourceBundle\Grid\Parser\LegacyGridExpressionParser;
use Sylius\Bundle\ResourceBundle\Grid\Parser\OptionsParserInterface;
use Sylius\Bundle\ResourceBundle\Grid\Parser\VariablesAwareOptionsParserInterface;
use Sylius\Bundle\ResourceBundle\Grid\View\ResourceGridView;
use Sylius\Component\Grid\Definition\Action;
use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Renderer\GridRendererInterface;
use Sylius\Component\Grid\Theme\GridThemeEngine;
use Sylius\Component\Grid\View\GridViewInterface;
use Sylius\Resource\Grid\View\GridContextAwareInterface;
use Twig\Environment;
use Webmozart\Assert\Assert;

final class TwigGridRenderer implements GridRendererInterface
{
    private GridRendererInterface $gridRenderer;

    private Environment $twig;

    private OptionsParserInterface $optionsParser;

    private array $actionTemplates;

    private ?LegacyGridExpressionParser $expressionParser;

    private ?GridThemeEngine $themeEngine;

    public function __construct(
        GridRendererInterface $gridRenderer,
        Environment $twig,
        OptionsParserInterface $optionsParser,
        array $actionTemplates = [],
        ?LegacyGridExpressionParser $expressionParser = null,
        ?GridThemeEngine $themeEngine = null,
    ) {
        $this->gridRenderer = $gridRenderer;
        $this->twig = $twig;
        $this->optionsParser = $optionsParser;
        $this->actionTemplates = $actionTemplates;
        $this->expressionParser = $expressionParser;
        $this->themeEngine = $themeEngine;
    }

    public function render(GridViewInterface $gridView, ?string $template = null): string
    {
        return $this->gridRenderer->render($gridView, $template);
    }

    /**
     * @param mixed $data
     */
    public function renderField(GridViewInterface $gridView, Field $field, $data): string
    {
        return $this->gridRenderer->renderField($gridView, $field, $data);
    }

    /**
     * @param mixed $data
     */
    public function renderAction(GridViewInterface $gridView, Action $action, $data = null): string
    {
        if (!$this->canParseOptions($gridView)) {
            return $this->gridRenderer->renderAction($gridView, $action, $data);
        }

        $type = $action->getType();
        $template = method_exists($action, 'getTemplate') ? $action->getTemplate() : null;
        $template ??= $this->actionTemplates[$type] ?? $this->themeEngine?->findTypeTemplate($gridView, 'action', $type);

        if (null === $template) {
            throw new \InvalidArgumentException(sprintf('Missing template for action type "%s".', $type));
        }

        $options = $this->parseOptions($gridView, $action->getOptions(), $data);

        return $this->twig->render($template, [
            'grid' => $gridView,
            'action' => $action,
            'data' => $data,
            'options' => $options,
        ]);
    }

    public function renderFilter(GridViewInterface $gridView, Filter $filter): string
    {
        return $this->gridRenderer->renderFilter($gridView, $filter);
    }

    private function canParseOptions(GridViewInterface $gridView): bool
    {
        return
            $gridView instanceof ResourceGridView ||
            ($gridView instanceof GridContextAwareInterface && $this->optionsParser instanceof VariablesAwareOptionsParserInterface)
        ;
    }

    /**
     * @param array<array-key, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    private function parseOptions(GridViewInterface $gridView, array $options, mixed $data): array
    {
        // BC layer: the resource grids are still parsed by the legacy options parser, from the request for the
        // ResourceGridView and from the grid context variables otherwise, then their "@=" expressions are evaluated
        // (see LegacyGridExpressionParser)
        if ($gridView instanceof ResourceGridView) {
            $options = $this->optionsParser->parseOptions($options, $gridView->getRequestConfiguration()->getRequest(), $data);
            $variables = $gridView->getVariables();
        } else {
            Assert::isInstanceOf($gridView, GridContextAwareInterface::class);
            Assert::isInstanceOf($this->optionsParser, VariablesAwareOptionsParserInterface::class);

            $variables = $gridView->getGridContext()->getVariables();
            $options = $this->optionsParser->parseOptionsWithVariables($options, $variables, $data);
        }

        return $this->expressionParser?->parseExpressions($options, $variables, ['resource' => $data]) ?? $options;
    }
}
