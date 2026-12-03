<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ArchitectureTest extends TestCase
{
    public function test_models_never_read_the_request_or_the_authenticated_user(): void
    {
        $this->assertNoFileMatches(app_path('Models'), '/(?<![\w>:$])(request|auth)\(|\b(Request|Auth)::/');
    }

    public function test_services_do_not_depend_on_controllers_requests_or_middleware(): void
    {
        $this->assertNoFileMatches(app_path('Services'), '/App\\\\Http\\\\(Controllers|Requests|Middleware)\\\\/');
    }

    public function test_request_path_never_calls_ingestion(): void
    {
        $this->assertNoFileMatches(app_path('Http'), '/App\\\\Services\\\\Ingestion\\\\/');
    }

    public function test_controllers_leave_eager_loading_and_pagination_to_modules(): void
    {
        $this->assertNoFileMatches(app_path('Http'), '/TitleRelations|[pP]aginate\(/');
    }

    public function test_services_hold_no_exceptions(): void
    {
        $this->assertNoFileMatches(app_path('Services'), '/class \w+ extends \w*Exception\b/');
    }

    public function test_the_patterns_catch_violations(): void
    {
        $this->assertMatchesRegularExpression('/TitleRelations|[pP]aginate\(/', '$query->cursorPaginate(30)');
        $this->assertMatchesRegularExpression('/class \w+ extends \w*Exception\b/', 'class LlmUnavailableException extends RuntimeException {}');
        $this->assertMatchesRegularExpression('/(?<![\w>:$])(request|auth)\(|\b(Request|Auth)::/', 'return auth()->id();');
        $this->assertMatchesRegularExpression('/App\\\\Http\\\\(Controllers|Requests|Middleware)\\\\/', 'use App\Http\Requests\Foo;');
        $this->assertMatchesRegularExpression('/App\\\\Services\\\\Ingestion\\\\/', 'use App\Services\Ingestion\TitleService;');
        $this->assertDoesNotMatchRegularExpression('/(?<![\w>:$])(request|auth)\(|\b(Request|Auth)::/', '$this->auth($x); $q->request();');
    }

    private function assertNoFileMatches(string $directory, string $pattern): void
    {
        foreach (File::allFiles($directory) as $file) {
            $this->assertDoesNotMatchRegularExpression($pattern, $file->getContents(), $file->getRelativePathname());
        }
    }
}
