<?php

namespace App\Data\DTOs\Search;

readonly class BenchmarkReport
{
    private const LATENCY = 'p95_ms';

    /**
     * @param  array<string, array<string, float>>  $results
     * @param  array<string, array<string, float>>  $limits
     */
    public function __construct(
        private array $results,
        private array $limits,
    ) {}

    public function passed(): bool
    {
        return collect($this->rows())->every('passed');
    }

    public function toMarkdown(): string
    {
        return collect($this->rows())
            ->map(fn (array $row) => sprintf(
                '| %s | %s | %s | %s %s | %s |',
                $row['suite'],
                $row['metric'],
                $this->format($row['metric'], $row['result']),
                $row['metric'] === self::LATENCY ? '≤' : '≥',
                $this->format($row['metric'], $row['limit']),
                $row['passed'] ? '✅' : '❌',
            ))
            ->prepend('|---|---|---:|---:|---|')
            ->prepend('| Suite | Metric | Result | Limit | |')
            ->join("\n")."\n";
    }

    /**
     * @return list<array{suite: string, metric: string, result: float, limit: float, passed: bool}>
     */
    private function rows(): array
    {
        $rows = [];

        foreach ($this->results as $suite => $results) {
            foreach ($this->limits[$suite] as $metric => $limit) {
                $result = $results[$metric];
                $rows[] = [
                    'suite' => $suite,
                    'metric' => $metric,
                    'result' => $result,
                    'limit' => $limit,
                    'passed' => $metric === self::LATENCY ? $result <= $limit : $result >= $limit,
                ];
            }
        }

        return $rows;
    }

    private function format(string $metric, float $value): string
    {
        return number_format($value, $metric === self::LATENCY ? 0 : 3, '.', '');
    }
}
