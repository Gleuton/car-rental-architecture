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
final class NoFrameworkInDomainRule implements Rule
{
    private const string CONTEXT_DOMAIN_PATH_PATTERN = '#/app/Core/[^/]+/Domain/#';

    private const array FRAMEWORK_HELPERS = [
        'abort', 'app', 'bcrypt', 'cache', 'collect', 'config', 'data_get', 'data_set', 'decrypt',
        'dispatch', 'encrypt', 'env', 'event', 'fake', 'info', 'logger', 'now', 'optional', 'report',
        'request', 'resolve', 'response', 'session', 'str', 'tap', 'today', 'value',
    ];

    /** @var list<string> */
    private array $forbiddenPrefixes;

    /** @param list<string> $forbiddenPrefixes */
    public function __construct(array $forbiddenPrefixes = [])
    {
        $this->forbiddenPrefixes = $forbiddenPrefixes !== []
            ? $forbiddenPrefixes : [
                'Illuminate\\',
                'App\\Models\\',
                'App\\Http\\',
            ];
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (! $this->isDomainFile($scope->getFile())) {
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
            RuleErrorBuilder::message(sprintf('❌ Domain layer cannot call framework helper: %s()', $functionName))
                ->identifier('architecture.domainFrameworkHelper')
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
        $forbiddenClassNames = array_filter($classNames, $this->isForbiddenClassName(...));

        return array_values(array_map(
            static fn (Name $className): IdentifierRuleError => RuleErrorBuilder::message(
                sprintf('❌ Domain layer cannot depend on framework class: %s', $className->toString())
            )->identifier('architecture.domainFrameworkDependency')->build(),
            $forbiddenClassNames,
        ));
    }

    private function isForbiddenClassName(Name $className): bool
    {
        foreach ($this->forbiddenPrefixes as $prefix) {
            if (str_starts_with($className->toString(), $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function isDomainFile(string $file): bool
    {
        $normalizedPath = str_replace('\\', '/', $file);

        return preg_match(self::CONTEXT_DOMAIN_PATH_PATTERN, $normalizedPath) === 1;
    }
}
