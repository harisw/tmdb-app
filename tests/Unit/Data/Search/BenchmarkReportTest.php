<?php

namespace Tests\Unit\Data\Search;

use App\Data\DTOs\Search\BenchmarkReport;
use PHPUnit\Framework\TestCase;

class BenchmarkReportTest extends TestCase
{
    public function test_quality_must_reach_its_limit_and_latency_must_stay_under_it(): void
    {
        $limits = ['answers' => ['recall' => 0.8, 'p95_ms' => 3000]];

        $this->assertTrue((new BenchmarkReport(['answers' => ['recall' => 0.8, 'p95_ms' => 3000]], $limits))->passed());
        $this->assertFalse((new BenchmarkReport(['answers' => ['recall' => 0.79, 'p95_ms' => 3000]], $limits))->passed());
        $this->assertFalse((new BenchmarkReport(['answers' => ['recall' => 0.8, 'p95_ms' => 3001]], $limits))->passed());
    }

    public function test_only_checks_suites_that_ran(): void
    {
        $limits = ['openai answers' => ['recall' => 0.8], 'groq answers' => ['recall' => 0.8]];

        $this->assertTrue((new BenchmarkReport(['openai answers' => ['recall' => 0.9]], $limits))->passed());
    }

    public function test_renders_each_metric_with_its_limit(): void
    {
        $report = new BenchmarkReport(
            ['answers' => ['faithfulness' => 0.75, 'p95_ms' => 2100.4]],
            ['answers' => ['faithfulness' => 0.9, 'p95_ms' => 3000]],
        );

        $this->assertStringContainsString('| answers | faithfulness | 0.750 | ≥ 0.900 | ❌ |', $report->toMarkdown());
        $this->assertStringContainsString('| answers | p95_ms | 2100 | ≤ 3000 | ✅ |', $report->toMarkdown());
    }
}
