<?php

namespace App\Jobs;

use App\Models\Title;
use App\Services\Ingestion\Providers\TitleProviderWriter;
use App\Services\Ingestion\Providers\WatchmodeService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class EnrichTitleProvidersLinkJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly Title $title)
    {
        $this->onQueue('enrichment');
    }

    public function handle(WatchmodeService $service, TitleProviderWriter $writer): void
    {
        Log::info("Enriching {$this->title->slug} Title");
        $dtos = $service->getProviders($this->title);
        if ($dtos->isEmpty()) {
            return;
        }

        $writer->upsert($dtos);
        $this->title->update([
            'enriched_at' => now(),
        ]);
    }
}
