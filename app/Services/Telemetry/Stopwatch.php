<?php

namespace App\Services\Telemetry;

readonly class Stopwatch
{
    private const NANOSECONDS_PER_MILLISECOND = 1_000_000;

    private function __construct(private int $startedAt) {}

    public static function start(): self
    {
        return new self(hrtime(true));
    }

    public function milliseconds(): float
    {
        return (hrtime(true) - $this->startedAt) / self::NANOSECONDS_PER_MILLISECOND;
    }
}
