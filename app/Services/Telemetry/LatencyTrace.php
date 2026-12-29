<?php

namespace App\Services\Telemetry;

use Closure;

class LatencyTrace
{
    /** @var array<string, float> */
    private array $steps = [];

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function measure(string $step, Closure $work): mixed
    {
        $stopwatch = Stopwatch::start();

        try {
            return $work();
        } finally {
            $this->record($step, $stopwatch->milliseconds());
        }
    }

    public function record(string $step, float $milliseconds): void
    {
        $this->steps[$step] = ($this->steps[$step] ?? 0.0) + $milliseconds;
    }

    /**
     * @return array<string, float>
     */
    public function steps(): array
    {
        return array_map(fn (float $milliseconds) => round($milliseconds, 1), $this->steps);
    }
}
