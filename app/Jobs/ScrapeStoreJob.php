<?php

namespace App\Jobs;

use App\Models\Store;
use App\Services\ProductScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScrapeStoreJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $timeout = 600; // 10 minutes
    public int $tries = 3;
    public int $backoff = 300; // 5 minutes between retries

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Store $store
    ) {
        $this->onQueue('scraping');
    }

    /**
     * Execute the job.
     */
    public function handle(ProductScraperService $scraper): void
    {
        Log::info("Job started: Scraping store {$this->store->name}");

        if (!$this->store->is_active) {
            Log::info("Skipping inactive store: {$this->store->name}");
            return;
        }

        $scraper->scrapeStore($this->store);

        Log::info("Job completed: Scraping store {$this->store->name}");
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed: Scraping store {$this->store->name}", [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
