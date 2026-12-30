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

namespace Sylius\Resource\Symfony\Maker;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

/**
 * Adds code to an existing class without reformatting the rest of the file.
 *
 * @internal
 */
final class ClassSourceEditor
{
    private readonly Node\Stmt\Namespace_ $namespace;

    private readonly Node\Stmt\Class_ $class;

    /** @var array<string, string> alias by imported class */
    private array $imports = [];

    /** @var array<string, true> lowercase short names that cannot be used for a new import */
    private array $reservedNames = [];

    /** @var list<string> */
    private array $newImports = [];

    /** @var list<string> */
    private array $newInterfaces = [];

    /** @var list<string> */
    private array $newTraits = [];

    /** @var list<string> */
    private array $newAttributes = [];

    public function __construct(private readonly string $sourceCode, string $className)
    {
        $nodeFinder = new NodeFinder();
        $statements = (new ParserFactory())->createForHostVersion()->parse($sourceCode) ?? [];

        $namespace = $nodeFinder->findFirstInstanceOf($statements, Node\Stmt\Namespace_::class);

        if (null === $namespace?->name || Node\Stmt\Namespace_::KIND_SEMICOLON !== $namespace->getAttribute('kind')) {
            throw new \InvalidArgumentException(sprintf('The file of the class "%s" must have a namespace, declared without braces.', $className));
        }

        $class = $nodeFinder->findFirst(
            $namespace->stmts,
            static fn (Node $node): bool => $node instanceof Node\Stmt\Class_ && $namespace->name . '\\' . $node->name === ltrim($className, '\\'),
        );

        if (!$class instanceof Node\Stmt\Class_) {
            throw new \InvalidArgumentException(sprintf('The class "%s" was not found in its file.', $className));
        }

        $this->namespace = $namespace;
        $this->class = $class;

        $this->collectNames($nodeFinder);
    }

    /**
     * Imports the class if possible, and returns the name to use in the code.
     */
    public function import(string $class): string
    {
        $class = ltrim($class, '\\');

        if (isset($this->imports[$class])) {
            return $this->imports[$class];
        }

        $position = strrpos($class, '\\');
        $shortName = false === $position ? $class : substr($class, $position + 1);

        if (false !== $position && substr($class, 0, $position) === (string) $this->namespace->name) {
            return in_array($shortName, $this->imports, true) ? '\\' . $class : $shortName;
        }

        if (isset($this->reservedNames[strtolower($shortName)])) {
            return '\\' . $class;
        }

        $this->reservedNames[strtolower($shortName)] = true;
        $this->newImports[] = $class;

        return $this->imports[$class] = $shortName;
    }

    public function addInterface(string $interface): void
    {
        $this->newInterfaces[] = $this->import($interface);
    }

    public function addTrait(string $trait): void
    {
        $this->newTraits[] = $this->import($trait);
    }

    /**
     * @param string $attribute the code of the attribute, without "#[" and "]"
     */
    public function addAttribute(string $attribute): void
    {
        $this->newAttributes[] = sprintf('#[%s]', $attribute);
    }

    public function getSourceCode(): string
    {
        // From the end to the start of the file, to keep the positions valid
        $sourceCode = $this->insertTraits($this->sourceCode);
        $sourceCode = $this->insertInterfaces($sourceCode);
        $sourceCode = $this->insertAttributes($sourceCode);

        return $this->insertImports($sourceCode);
    }

    private function collectNames(NodeFinder $nodeFinder): void
    {
        foreach ($this->namespace->stmts as $statement) {
            if (!$statement instanceof Node\Stmt\Use_ && !$statement instanceof Node\Stmt\GroupUse) {
                continue;
            }

            $prefix = $statement instanceof Node\Stmt\GroupUse ? $statement->prefix . '\\' : '';

            foreach ($statement->uses as $use) {
                if (Node\Stmt\Use_::TYPE_NORMAL !== ($statement->type | $use->type)) {
                    continue;
                }

                $alias = (string) $use->getAlias();
                $this->imports[$prefix . $use->name] = $alias;
                $this->reservedNames[strtolower($alias)] = true;
            }
        }

        // Names resolved in the namespace of the file: an import with the same name would change their meaning
        foreach ($this->namespace->stmts as $statement) {
            if ($statement instanceof Node\Stmt\Use_ || $statement instanceof Node\Stmt\GroupUse) {
                continue;
            }

            if ($statement instanceof Node\Stmt\ClassLike) {
                $this->reservedNames[strtolower((string) $statement->name)] = true;
            }

            foreach ($nodeFinder->findInstanceOf([$statement], Node\Name::class) as $name) {
                if (!$name->isFullyQualified()) {
                    $this->reservedNames[strtolower($name->getFirst())] = true;
                }
            }
        }

        foreach (\PhpToken::tokenize($this->sourceCode) as $token) {
            if (!$token->is(\T_DOC_COMMENT)) {
                continue;
            }

            // Only the tags, as the other lines are plain text
            preg_match_all('/@\w.*$/m', $token->text, $tags);
            preg_match_all('/(?<![\\\\\w$@])[A-Z]\w*/', implode("\n", $tags[0]), $names);

            foreach ($names[0] as $name) {
                $this->reservedNames[strtolower($name)] = true;
            }
        }
    }

    private function insertTraits(string $sourceCode): string
    {
        if ([] === $this->newTraits) {
            return $sourceCode;
        }

        $position = $this->getClassBodyStart();
        $firstMember = $this->class->stmts[0] ?? null;
        $separator = null === $firstMember || $firstMember instanceof Node\Stmt\TraitUse ? '' : "\n";
        $code = implode('', array_map(static fn (string $trait): string => "\n    use $trait;", $this->newTraits));

        return $this->insert($sourceCode, $position, $code . $separator);
    }

    private function insertInterfaces(string $sourceCode): string
    {
        if ([] === $this->newInterfaces) {
            return $sourceCode;
        }

        $prefix = [] === $this->class->implements ? ' implements ' : ', ';

        return $this->insert($sourceCode, $this->getClassHeaderEnd(), $prefix . implode(', ', $this->newInterfaces));
    }

    private function insertAttributes(string $sourceCode): string
    {
        if ([] === $this->newAttributes) {
            return $sourceCode;
        }

        $code = implode("\n", $this->newAttributes);
        $attributeGroups = $this->class->attrGroups;

        if ([] === $attributeGroups) {
            return $this->insert($sourceCode, $this->class->getStartFilePos(), $code . "\n");
        }

        return $this->insert($sourceCode, end($attributeGroups)->getEndFilePos() + 1, "\n" . $code);
    }

    private function insertImports(string $sourceCode): string
    {
        $uses = array_values(array_filter(
            $this->namespace->stmts,
            static fn (Node $node): bool => $node instanceof Node\Stmt\Use_ && Node\Stmt\Use_::TYPE_NORMAL === $node->type,
        ));

        $imports = $this->newImports;
        sort($imports, \SORT_STRING | \SORT_FLAG_CASE);

        if ([] === $uses) {
            if ([] === $imports) {
                return $sourceCode;
            }

            /** @var Node\Name $namespaceName */
            $namespaceName = $this->namespace->name;
            $position = (int) strpos($sourceCode, ';', $namespaceName->getEndFilePos()) + 1;

            return $this->insert($sourceCode, $position, "\n\n" . implode("\n", array_map($this->createUse(...), $imports)));
        }

        foreach (array_reverse($imports) as $import) {
            $sourceCode = $this->insertImport($sourceCode, $import, $uses);
        }

        return $sourceCode;
    }

    /**
     * @param non-empty-list<Node\Stmt\Use_> $uses
     */
    private function insertImport(string $sourceCode, string $import, array $uses): string
    {
        foreach ($uses as $use) {
            if (strcasecmp($import, (string) $use->uses[0]->name) < 0) {
                return $this->insert($sourceCode, $use->getStartFilePos(), $this->createUse($import) . "\n");
            }
        }

        return $this->insert($sourceCode, end($uses)->getEndFilePos() + 1, "\n" . $this->createUse($import));
    }

    private function createUse(string $class): string
    {
        return sprintf('use %s;', $class);
    }

    private function getClassHeaderEnd(): int
    {
        $implements = $this->class->implements;
        $lastNode = [] !== $implements ? end($implements) : ($this->class->extends ?? $this->class->name);

        return ($lastNode?->getEndFilePos() ?? $this->class->getStartFilePos()) + 1;
    }

    private function getClassBodyStart(): int
    {
        $headerEnd = $this->getClassHeaderEnd();

        // Not a text search, as a comment can have a brace
        foreach (\PhpToken::tokenize($this->sourceCode) as $token) {
            if ($token->pos >= $headerEnd && '{' === $token->text) {
                return $token->pos + 1;
            }
        }

        throw new \LogicException('The class has no body.');
    }

    private function insert(string $sourceCode, int $position, string $code): string
    {
        if (str_contains($this->sourceCode, "\r\n")) {
            $code = str_replace("\n", "\r\n", $code);
        }

        return substr_replace($sourceCode, $code, $position, 0);
    }
}
