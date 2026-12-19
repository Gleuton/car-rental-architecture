<?php

declare(strict_types=1);

namespace Tests\Unit\Support\PHPStan\Rules;

use App\Core\Shared\Infra\Adapters\LaravelUploadedFileAdapter;
use App\Core\Shared\Infra\Clock\LaravelClock;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PHPStan\Rules\NoFrameworkInApplicationRule;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoFrameworkInApplicationRule>
 */
final class NoFrameworkInApplicationRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__.'/../../../../Fixtures/PHPStan/app/Core/Fake';

    private const int IMPORT_LINE = 7;

    protected function getRule(): Rule
    {
        return new NoFrameworkInApplicationRule();
    }

    public function test_reports_illuminate_import_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingIlluminate.php'],
            [[$this->errorFor(Str::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_illuminate_import_inside_nested_application_folder(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/DTOs/NestedApplicationUsingIlluminate.php'],
            [[$this->errorFor(UploadedFile::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_eloquent_model_import_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingAppModels.php'],
            [[$this->errorFor(User::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_http_layer_import_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingAppHttp.php'],
            [[$this->errorFor(Controller::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_inline_fully_qualified_name_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingInlineFullyQualifiedName.php'],
            [[$this->errorFor(Str::class), 11]],
        );
    }

    public function test_reports_inline_fully_qualified_type_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingInlineFullyQualifiedType.php'],
            [[$this->errorFor(Request::class), 9]],
        );
    }

    public function test_reports_each_grouped_import_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingGroupedImport.php'],
            [
                [$this->errorFor(Arr::class), self::IMPORT_LINE],
                [$this->errorFor(Str::class), self::IMPORT_LINE],
            ],
        );
    }

    public function test_reports_framework_helper_calls_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationCallingFrameworkHelpers.php'],
            [
                ['❌ Application layer cannot call framework helper: now()', 11],
                ['❌ Application layer cannot call framework helper: collect()', 17],
            ],
        );
    }

    public function test_allows_application_depending_only_on_core_classes(): void
    {
        $this->analyse([self::FIXTURES.'/Application/CleanApplication.php'], []);
    }

    public function test_leaves_domain_files_to_the_domain_rule(): void
    {
        $this->analyse([self::FIXTURES.'/Domain/DomainUsingIlluminate.php'], []);
    }

    public function test_allows_illuminate_import_in_infra_layer(): void
    {
        $this->analyse([self::FIXTURES.'/Infra/InfraUsingIlluminate.php'], []);
    }

    public function test_allows_illuminate_import_in_infra_subfolder_named_application(): void
    {
        $this->analyse([self::FIXTURES.'/Infra/Application/InfraSubfolderNamedApplicationUsingIlluminate.php'], []);
    }

    public function test_reports_infra_layer_import_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingInfra.php'],
            [[$this->layerErrorFor(LaravelUploadedFileAdapter::class), self::IMPORT_LINE]],
        );
    }

    public function test_reports_inline_fully_qualified_infra_name_inside_context_application(): void
    {
        $this->analyse(
            [self::FIXTURES.'/Application/ApplicationUsingInlineFullyQualifiedInfraName.php'],
            [[$this->layerErrorFor(LaravelClock::class), 11]],
        );
    }

    public function test_allows_application_of_another_context_inside_context_application(): void
    {
        $this->analyse([self::FIXTURES.'/Application/ApplicationUsingAnotherApplication.php'], []);
    }

    private function layerErrorFor(string $import): string
    {
        return sprintf('❌ Application layer cannot depend on Infra layer class: %s', $import);
    }

    private function errorFor(string $import): string
    {
        return sprintf('❌ Application layer cannot depend on framework class: %s', $import);
    }
}
