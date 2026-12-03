<?php

namespace App\Console\Commands;

use App\Domain\Enums\TimeWindow;
use App\Domain\Enums\TitleType;
use App\Jobs\EnrichSearchEmbeddingsBatchJob;
use App\Jobs\EnrichTitleCreditsBatchJob;
use App\Jobs\EnrichTitleEmbeddingsBatchJob;
use App\Jobs\EnrichTitleKeywordBatchJob;
use App\Jobs\EnrichTitleProvidersBatchJob;
use App\Jobs\EnrichTitleProvidersLinkBatchJob;
use App\Jobs\EnrichTopTitlesProvidersBatchJob;
use App\Jobs\FetchPopularTitlesJob;
use App\Jobs\FetchTitlesJob;
use App\Jobs\FetchTrendingTitlesJob;
use App\Jobs\FetchUpcomingTitlesJob;
use App\Jobs\MaterializeTitleSimilaritiesBatchJob;
use App\Jobs\SyncTitlePopularityJob;
use App\Jobs\TitlesBatchInsertJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Context;
use Log;

class RunJob extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'run:job';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run Job by command';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        Context::add('trigger', 'run:job');

        $jobClass = $this->choice('Which job class do you want to run?',
            [FetchTrendingTitlesJob::class, FetchPopularTitlesJob::class, FetchUpcomingTitlesJob::class,
                EnrichTitleProvidersBatchJob::class, TitlesBatchInsertJob::class,
                EnrichTitleCreditsBatchJob::class, EnrichTitleEmbeddingsBatchJob::class,
                MaterializeTitleSimilaritiesBatchJob::class, EnrichTitleProvidersLinkBatchJob::class, EnrichTopTitlesProvidersBatchJob::class,
                EnrichSearchEmbeddingsBatchJob::class, SyncTitlePopularityJob::class, EnrichTitleKeywordBatchJob::class],
        );
        switch ($jobClass) {
            case FetchTrendingTitlesJob::class:
                $this->runFetchTrendingTitles();
                break;
            case FetchPopularTitlesJob::class:
            case FetchUpcomingTitlesJob::class:
                $this->runFetchTitles($jobClass);
                break;
            case EnrichTitleProvidersBatchJob::class:
                $this->runEnrichTitlesProvider();
                break;
            case TitlesBatchInsertJob::class:
                $this->runTitleBatchInsert();
                break;
            case EnrichTitleCreditsBatchJob::class:
                $this->runEnrichTitleCredits();
                break;
            case EnrichTitleEmbeddingsBatchJob::class:
                $this->runEnrichTitleEmbeddings();
                break;
            case MaterializeTitleSimilaritiesBatchJob::class:
                $this->runMaterializeSimilarities();
                break;
            case EnrichTitleProvidersLinkBatchJob::class:
                $this->runEnrichTitleProvidersLink();
                break;
            case EnrichTopTitlesProvidersBatchJob::class:
                EnrichTopTitlesProvidersBatchJob::dispatch();
                break;
            case EnrichSearchEmbeddingsBatchJob::class:
                $this->runEnrichSearchEmbeddings();
                break;
            case SyncTitlePopularityJob::class:
                $this->runSyncTitlePopularity();
                break;
            case EnrichTitleKeywordBatchJob::class:
                $this->runEnrichTitleKeywords();
                break;
            default:
                $this->error('Unknown job class');
        }
        $this->info('*** DONE ***');
    }

    private function runFetchTrendingTitles(): void
    {
        $timeWindow = TimeWindow::from($this->choice('Which time window?',
            TimeWindow::values()
        ));
        $titleType = TitleType::from($this->choice('Which type of title?',
            TitleType::values()
        ));
        $limit = $this->askCount('How many new titles to insert?');
        Log::info('Running run Job', [
            'timeWindow' => $timeWindow->value,
            'titleType' => $titleType->value,
            'limit' => $limit,
        ]);
        FetchTrendingTitlesJob::dispatch($timeWindow, $titleType, $limit);
    }

    /**
     * @param  class-string<FetchTitlesJob>  $jobClass
     */
    private function runFetchTitles(string $jobClass): void
    {
        $titleType = TitleType::from($this->choice('Which type of title?',
            TitleType::values()
        ));
        $limit = $this->askCount('How many new titles to insert?');
        Log::info('Running run Job', [
            'job' => $jobClass,
            'titleType' => $titleType->value,
            'limit' => $limit,
        ]);
        $jobClass::dispatch($titleType, $limit);
    }

    private function runEnrichTitlesProvider(): void
    {
        $limit = $this->askCount('Limit titles?');
        EnrichTitleProvidersBatchJob::dispatch($limit);
    }

    private function runEnrichTitleKeywords(): void
    {
        $limit = $this->askCount('Limit titles?', '500');
        EnrichTitleKeywordBatchJob::dispatch($limit);
    }

    private function runEnrichTitleProvidersLink(): void
    {
        $limit = $this->askCount('Limit titles?', '100');
        EnrichTitleProvidersLinkBatchJob::dispatch($limit);
    }

    private function runTitleBatchInsert(): void
    {
        $batchSize = $this->askCount('Size of batch?', '10000');
        TitlesBatchInsertJob::dispatch($batchSize);
    }

    private function runEnrichTitleCredits(): void
    {
        $limit = $this->askCount('Limit titles?', '10');
        EnrichTitleCreditsBatchJob::dispatch($limit);
    }

    private function runEnrichTitleEmbeddings(): void
    {
        $limit = $this->askCount('Limit titles?', '10');
        EnrichTitleEmbeddingsBatchJob::dispatch($limit);
    }

    private function runEnrichSearchEmbeddings(): void
    {
        $limit = $this->askCount('Limit titles?', '1000');
        EnrichSearchEmbeddingsBatchJob::dispatch($limit);
    }

    private function runSyncTitlePopularity(): void
    {
        $titleType = TitleType::from($this->choice('Which type of title?',
            TitleType::values()
        ));
        $maxRows = $this->askCount('Maximum titles to update?', '30000');
        SyncTitlePopularityJob::dispatch($titleType, maxRows: $maxRows);
    }

    private function runMaterializeSimilarities(): void
    {
        $limit = $this->askCount('Limit titles?', '1000');
        $includeFresh = $this->confirm('Include titles materialized within the last week? (No = only stale or missing)', false);
        MaterializeTitleSimilaritiesBatchJob::dispatch($limit, $includeFresh);
    }

    private function askCount(string $question, ?string $default = null): int
    {
        $answer = trim((string) $this->ask($question, $default));

        if (! ctype_digit($answer)) {
            $this->fail("{$question} needs a whole number of zero or more, got \"{$answer}\".");
        }

        return (int) $answer;
    }
}
