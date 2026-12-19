<?php

declare(strict_types=1);

namespace App\Support\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
abstract class FrameworkFreeLayerRule implements Rule
{
    private const array FRAMEWORK_HELPERS = [
        'abort', 'app', 'bcrypt', 'cache', 'collect', 'config', 'data_get', 'data_set', 'decrypt',
        'dispatch', 'encrypt', 'env', 'event', 'fake', 'info', 'logger', 'now', 'optional', 'report',
        'request', 'resolve', 'response', 'session', 'str', 'tap', 'today', 'value',
    ];

    private const array FORBIDDEN_NAMESPACE_PREFIXES = [
        'Illuminate\\',
        'App\\Models\\',
        'App\\Http\\',
    ];

    private const string CORE_LAYER_NAMESPACE_PATTERN = '#^App\\\\Core\\\\[^\\\\]+\\\\(?<layer>[^\\\\]+)\\\\#';

    abstract protected function layerName(): string;

    /**
     * @return list<string>
     */
    abstract protected function forbiddenCoreLayers(): array;

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (! $this->isLayerFile($scope->getFile())) {
            return [];
        }

        if ($node instanceof Use_) {
            return $this->errorsForClassNames($this->importedNamesOf($node));
        }

        if ($node instanceof GroupUse) {
            return $this->errorsForClassNames($this->groupImportedNamesOf($node));
        }

        if ($node instanceof FuncCall) {
            return $this->errorsForHelperCall($node);
        }

        return $this->errorsForClassNames($this->inlineFullyQualifiedNamesOf($node));
    }

    /**
     * @return list<Name>
     */
    private function importedNamesOf(Use_ $import): array
    {
        return array_map(static fn (UseItem $useItem): Name => $useItem->name, $import->uses);
    }

    /**
     * @return list<Name>
     */
    private function groupImportedNamesOf(GroupUse $groupImport): array
    {
        return array_map(
            static fn (UseItem $useItem): Name => Name::concat($groupImport->prefix, $useItem->name, $useItem->name->getAttributes()),
            $groupImport->uses,
        );
    }

    /**
     * @return list<Name>
     */
    private function inlineFullyQualifiedNamesOf(Node $node): array
    {
        $typeNodes = array_filter(
            [...$this->directChildNodesOf($node), ...$this->signatureTypesOf($node)],
            static fn (mixed $candidate): bool => $candidate instanceof Name || $candidate instanceof ComplexType,
        );
        $namesInTypes = (new NodeFinder())->findInstanceOf($typeNodes, FullyQualified::class);

        return array_values(array_filter($namesInTypes, $this->isWrittenAsFullyQualified(...)));
    }

    /**
     * @return list<mixed>
     */
    private function directChildNodesOf(Node $node): array
    {
        return array_merge(...array_map(
            static fn (string $subNodeName): array => (array) $node->{$subNodeName},
            $node->getSubNodeNames(),
        ));
    }

    /**
     * @return list<Node|null>
     */
    private function signatureTypesOf(Node $node): array
    {
        if (! $node instanceof FunctionLike) {
            return [];
        }

        $parameterTypes = array_map(static fn (Param $parameter): ?Node => $parameter->type, $node->getParams());

        return [...$parameterTypes, $node->getReturnType()];
    }

    private function isWrittenAsFullyQualified(Name $name): bool
    {
        return $name->getAttribute('originalName') instanceof FullyQualified;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function errorsForHelperCall(FuncCall $call): array
    {
        if (! $call->name instanceof Name) {
            return [];
        }

        $functionName = $call->name->toLowerString();

        if (! in_array($functionName, self::FRAMEWORK_HELPERS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('❌ %s layer cannot call framework helper: %s()', $this->layerName(), $functionName))
                ->identifier(sprintf('architecture.%sFrameworkHelper', lcfirst($this->layerName())))
                ->build(),
        ];
    }

    /**
     * @param  list<Name>  $classNames
     *
     * @return list<IdentifierRuleError>
     */
    private function errorsForClassNames(array $classNames): array
    {
        return array_values(array_filter(array_map($this->errorForClassName(...), $classNames)));
    }

    private function errorForClassName(Name $className): ?IdentifierRuleError
    {
        if ($this->isFrameworkClassName($className)) {
            return $this->frameworkDependencyError($className);
        }

        $forbiddenCoreLayer = $this->forbiddenCoreLayerOf($className);

        if ($forbiddenCoreLayer === null) {
            return null;
        }

        return $this->coreLayerDependencyError($className, $forbiddenCoreLayer);
    }

    private function isFrameworkClassName(Name $className): bool
    {
        foreach (self::FORBIDDEN_NAMESPACE_PREFIXES as $prefix) {
            if (str_starts_with($className->toString(), $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function forbiddenCoreLayerOf(Name $className): ?string
    {
        if (preg_match(self::CORE_LAYER_NAMESPACE_PATTERN, $className->toString(), $matches) !== 1) {
            return null;
        }

        if (! in_array($matches['layer'], $this->forbiddenCoreLayers(), true)) {
            return null;
        }

        return $matches['layer'];
    }

    private function frameworkDependencyError(Name $className): IdentifierRuleError
    {
        return RuleErrorBuilder::message(
            sprintf('❌ %s layer cannot depend on framework class: %s', $this->layerName(), $className->toString())
        )->identifier(sprintf('architecture.%sFrameworkDependency', lcfirst($this->layerName())))->build();
    }

    private function coreLayerDependencyError(Name $className, string $forbiddenCoreLayer): IdentifierRuleError
    {
        return RuleErrorBuilder::message(
            sprintf('❌ %s layer cannot depend on %s layer class: %s', $this->layerName(), $forbiddenCoreLayer, $className->toString())
        )->identifier(sprintf('architecture.%s%sDependency', lcfirst($this->layerName()), $forbiddenCoreLayer))->build();
    }

    private function isLayerFile(string $file): bool
    {
        $normalizedPath = str_replace('\\', '/', $file);
        $contextLayerPathPattern = sprintf('#/app/Core/[^/]+/%s/#', preg_quote($this->layerName(), '#'));

        return preg_match($contextLayerPathPattern, $normalizedPath) === 1;
    }
}
