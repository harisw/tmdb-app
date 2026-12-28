<?php

namespace Tests\Feature\Console;

use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SearchBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_to_run_outside_an_eval_database(): void
    {
        $title = Title::factory()->create();

        try {
            $this->artisan('search:benchmark')->run();
            $this->fail('Expected the benchmark to refuse this database.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('_eval', $e->getMessage());
        }

        $this->assertModelExists($title);
    }
}
