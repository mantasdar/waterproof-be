<?php

namespace App\Console\Commands;

use App\Jobs\ScrapeStoreJob;
use App\Models\Store;
use Illuminate\Console\Command;

class ScrapeProductsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:scrape
                            {--store= : Scrape specific store by code}
                            {--all : Scrape all active stores}
                            {--sync : Run synchronously instead of queuing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape waterproof products from configured stores';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting product scraping...');

        $stores = $this->getStoresToScrape();

        if ($stores->isEmpty()) {
            $this->error('No stores found to scrape!');
            return 1;
        }

        $this->info("Found {$stores->count()} store(s) to scrape");

        foreach ($stores as $store) {
            if ($this->option('sync')) {
                $this->info(string: "Scraping {$store->name} synchronously...");
                ScrapeStoreJob::dispatchSync($store);
                $this->info("✓ Completed {$store->name}");
            } else {
                ScrapeStoreJob::dispatch($store);
                $this->info("✓ Queued {$store->name}");
            }
        }

        if (!$this->option('sync')) {
            $this->info('Jobs queued successfully! Run queue worker to process:');
            $this->comment('php artisan queue:work');
        }

        return 0;
    }

    /**
     * Get stores to scrape based on options
     */
    protected function getStoresToScrape()
    {
        if ($storeCode = $this->option('store')) {
            return Store::where('code', $storeCode)
                ->where('is_active', true)
                ->get();
        }

        if ($this->option('all')) {
            return Store::where('is_active', true)->get();
        }

        // Interactive selection
        $stores = Store::where('is_active', true)->get();

        if ($stores->isEmpty()) {
            return collect();
        }

        $choices = $stores->pluck('name', 'id')->toArray();
        $choices['all'] = 'All stores';

        $selected = $this->choice(
            'Which store would you like to scrape?',
            $choices,
            'all'
        );

        if ($selected === 'All stores') {
            return $stores;
        }

        return $stores->where('name', $selected);
    }
}
