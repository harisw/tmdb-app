<?php

namespace Tests\Unit\Services\Telemetry;

use App\Services\Telemetry\Stopwatch;
use PHPUnit\Framework\TestCase;

class StopwatchTest extends TestCase
{
    public function test_reports_the_elapsed_time_in_milliseconds(): void
    {
        $before = microtime(true);
        $stopwatch = Stopwatch::start();
        usleep(2_000);
        $elapsed = $stopwatch->milliseconds();
        $after = microtime(true);

        $this->assertGreaterThanOrEqual(2, $elapsed);
        $this->assertLessThanOrEqual(($after - $before) * 1000 + 1, $elapsed);
    }
}
