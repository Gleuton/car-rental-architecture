<?php

declare(strict_types=1);

namespace Tests\Unit\Support\PHPStan\Rules;

use App\Core\Rental\Infra\Locks\EloquentCarLock;
use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Infra\Clock\LaravelClock;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PHPStan\Rules\NoFrameworkInDomainRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoFrameworkInDomainRule>
 */
final class NoFrameworkInDomainRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__.'/../../../../Fixtures/PHPStan/app/Core/Fake';

    private const int IMPORT_LINE = 7;

    protected function getRule(): Rule
    {
        return new NoFrameworkInDomainRule();
    }

    public function test_reports_illuminate_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingIlluminate.php'],
            [[$this->errorFor(Str::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_illuminate_import_inside_nested_domain_folder(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/Entity/NestedDomainUsingIlluminate.php'],
            [[$this->errorFor(Str::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_eloquent_model_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingAppModels.php'],
            [[$this->errorFor(User::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_http_layer_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingAppHttp.php'],
            [[$this->errorFor(Controller::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_inline_fully_qualified_name_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingInlineFullyQualifiedName.php'],
            [[$this->errorFor(Str::class), 11]],
        );
    }

    public function test_reports_inline_fully_qualified_type_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingInlineFullyQualifiedType.php'],
            [[$this->errorFor(Collection::class), 9]],
        );
    }

    public function test_leaves_application_inline_fully_qualified_name_to_the_application_rule(): void
    {
        $this->analyse([self::FIXTURES.'/Application/ApplicationUsingInlineFullyQualifiedName.php'], []);
    }

    public function test_reports_each_grouped_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingGroupedImport.php'],
            [
                [$this->errorFor(Arr::class), self::IMPORT_LINE],
                [$this->errorFor(Str::class), self::IMPORT_LINE],
            ],
        );
    }

    public function test_leaves_application_grouped_import_to_the_application_rule(): void
    {
        $this->analyse([self::FIXTURES.'/Application/ApplicationUsingGroupedImport.php'], []);
    }

    public function test_reports_framework_helper_calls_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainCallingFrameworkHelpers.php'],
            [
                ['❌ Domain layer cannot call framework helper: now()', 11],
                ['❌ Domain layer cannot call framework helper: collect()', 17],
                ['❌ Domain layer cannot call framework helper: today()', 22],
            ],
        );
    }

    public function test_leaves_application_framework_helper_calls_to_the_application_rule(): void
    {
        $this->analyse([self::FIXTURES.'/Application/ApplicationCallingFrameworkHelpers.php'], []);
    }

    public function test_allows_framework_free_domain(): void
    {
        $this->analyse([self::FIXTURES.'/Domain/CleanDomain.php'], []);
    }

    public function test_leaves_application_illuminate_import_to_the_application_rule(): void
    {
        $this->analyse([self::FIXTURES.'/Application/ApplicationUsingIlluminate.php'], []);
    }

    public function test_allows_illuminate_import_in_infra_layer(): void
    {
        $this->analyse([self::FIXTURES.'/Infra/InfraUsingIlluminate.php'], []);
    }

    public function test_allows_illuminate_import_in_infra_subfolder_named_domain(): void
    {
        $this->analyse([self::FIXTURES.'/Infra/Domain/InfraSubfolderNamedDomainUsingIlluminate.php'], []);
    }

    public function test_reports_application_layer_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingApplication.php'],
            [[$this->layerErrorFor('Application', TransactionManagerInterface::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_infra_layer_import_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingInfra.php'],
            [[$this->layerErrorFor('Infra', LaravelClock::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_inline_fully_qualified_infra_type_inside_context_domain(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Domain/DomainUsingInlineFullyQualifiedInfraType.php'],
            [[$this->layerErrorFor('Infra', EloquentCarLock::class), 9]],
        );
    }

    public function test_allows_domain_of_another_context_inside_context_domain(): void
    {
        $this->analyse([self::FIXTURES.'/Domain/DomainUsingAnotherContextDomain.php'], []);
    }

    private function layerErrorFor(string $outerLayer, string $import): string
    {
        return sprintf('❌ Domain layer cannot depend on %s layer class: %s', $outerLayer, $import);
    }

    private function errorFor(string $import): string
    {
        return sprintf('❌ Domain layer cannot depend on framework class: %s', $import);
    }
}
