<?php

namespace App\Console\Commands;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\Search\BenchmarkReport;
use App\Data\DTOs\Search\RankingScore;
use App\Data\DTOs\Search\TitleAnswer;
use App\Data\DTOs\SearchFiltersData;
use App\Domain\Enums\FeatureFlag;
use App\Models\Country;
use App\Models\Title;
use App\Services\Llm\HttpRecorder;
use App\Services\Search\FaithfulnessJudge;
use App\Services\Search\HybridSearchService;
use App\Services\Search\TitleAnswerService;
use App\Services\Search\TitleSearchService;
use App\Services\Telemetry\Stopwatch;
use Closure;
use Database\Seeders\SearchBenchmarkSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

#[Signature('search:benchmark
    {--record : Call the live APIs for requests that have no recorded response, and save them}
    {--markdown= : Write the results to this path}')]
#[Description('Score search and answers on a fixed catalogue in an *_eval database, and fail when a metric misses its limit')]
class SearchBenchmark extends Command
{
    private const CUTOFF = 10;

    private HttpRecorder $recorder;

    public function handle(HybridSearchService $ranker, TitleSearchService $search, TitleAnswerService $answers, FaithfulnessJudge $judge): int
    {
        $this->useRecordedResponses();
        $this->call('db:seed', ['--class' => SearchBenchmarkSeeder::class, '--force' => true]);
        $this->rankVectorsExactly();
        FeatureFlag::HydeSearch->setActive(true);
        $providers = config('services.llm.providers');
        $slugs = Title::pluck('slug', 'id');
        $viewer = new ViewerContext(countryId: Country::where('iso2', SearchBenchmarkSeeder::COUNTRY)->value('id'));

        $scoreRanking = function (Collection $ranked, array $relevant) {
            $score = RankingScore::of($ranked, $relevant);

            return ['recall' => $score->recall, 'mrr' => $score->reciprocalRank];
        };

        $results = [
            'search' => $this->evaluate(
                'search-golden-set.json',
                fn (string $query) => $ranker->hybridIds($query, self::CUTOFF)->map(fn (int $id) => $slugs[$id]),
                $scoreRanking,
            ),
            'hyde search' => $this->evaluate(
                'search-golden-set.json',
                fn (string $query) => $this->through('openai', fn () => $search->top(new SearchFiltersData(q: $query), self::CUTOFF, [])->pluck('slug')),
                $scoreRanking,
            ),
        ];

        foreach ($providers as $provider) {
            $results["{$provider} answers"] = $this->evaluate(
                'answer-golden-set.json',
                fn (string $query) => $this->through($provider, fn () => $answers->answer(new SearchFiltersData(q: $query), $viewer)),
                fn (TitleAnswer $answer, array $relevant) => [
                    'recall' => RankingScore::of($answer->candidates->pluck('slug'), $relevant)->recall,
                    'mrr' => RankingScore::of($answer->picks->pluck('title.slug'), $relevant)->reciprocalRank,
                    'faithfulness' => $this->through('openai', fn () => $judge->score($answer->picks)),
                ],
            );
        }

        $report = new BenchmarkReport($results, config('search.limits'));

        if ($this->option('record')) {
            $this->recorder->save();
        }

        if ($this->option('markdown')) {
            File::put($this->option('markdown'), $report->toMarkdown());
        }

        $this->line($report->toMarkdown());

        return $report->passed() ? self::SUCCESS : self::FAILURE;
    }

    private function rankVectorsExactly(): void
    {
        DB::statement('SET enable_indexscan = off');
    }

    private function useRecordedResponses(): void
    {
        config([
            'cache.default' => 'array',
            'pennant.default' => 'array',
            'services.openai.key' => config('services.openai.key') ?: 'replay',
            'services.groq.key' => config('services.groq.key') ?: 'replay',
            'services.openrouter.key' => config('services.openrouter.key') ?: 'replay',
            'services.langfuse.public_key' => null,
        ]);

        $this->recorder = new HttpRecorder(database_path('eval/recordings.json.gz'), (bool) $this->option('record'));
        Http::globalMiddleware($this->recorder);
    }

    /**
     * @template TResult
     *
     * @param  Closure(string): TResult  $run
     * @param  Closure(TResult, list<string>): array<string, float|null>  $score
     * @return array<string, float>
     */
    private function evaluate(string $goldenSet, Closure $run, Closure $score): array
    {
        Cache::store('array')->flush();
        $scores = [];
        $latencies = [];

        foreach (File::json(database_path("eval/{$goldenSet}"), JSON_THROW_ON_ERROR) as ['query' => $query, 'relevant' => $relevant]) {
            [$result, $latencies[]] = $this->timed(fn () => $run($query));
            $scores[] = $metrics = $score($result, $relevant);

            if ($metrics['mrr'] === 0.0 || ($metrics['faithfulness'] ?? 1.0) < 1.0) {
                $this->line("  {$query}: ".json_encode($metrics));
            }
        }

        sort($latencies);
        $averages = [];

        foreach (array_keys($scores[0]) as $metric) {
            $averages[$metric] = (float) collect(array_column($scores, $metric))->avg();
        }

        return [...$averages, 'p95_ms' => $latencies[(int) ceil(count($latencies) * 0.95) - 1]];
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $run
     * @return TResult
     */
    private function through(string $provider, Closure $run): mixed
    {
        config(['services.llm.providers' => [$provider]]);

        return $run();
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $run
     * @return array{TResult, float}
     */
    private function timed(Closure $run): array
    {
        $stopwatch = Stopwatch::start();
        $replayedBefore = $this->recorder->replayedMilliseconds();
        $result = $run();

        return [$result, $stopwatch->milliseconds() + $this->recorder->replayedMilliseconds() - $replayedBefore];
    }
}
