<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Services\ProductScraperService;
use Illuminate\Console\Command;

class TestScraperCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scraper:test
                            {store? : Store code to test}
                            {--ai : Force AI-based scraping}
                            {--limit=5 : Limit number of products to display}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the product scraper on a specific store';

    /**
     * Execute the console command.
     */
    public function handle(ProductScraperService $scraper)
    {
        $storeCode = $this->argument('store');
        $forceAI = $this->option('ai');
        $limit = (int) $this->option('limit');

        // If no store specified, show available stores
        if (!$storeCode) {
            $this->showAvailableStores();
            return Command::SUCCESS;
        }

        // Find the store
        $store = Store::where('code', $storeCode)->first();

        if (!$store) {
            $this->error("Store not found: {$storeCode}");
            $this->newLine();
            $this->showAvailableStores();
            return Command::FAILURE;
        }

        $this->info("Testing scraper for: {$store->name}");
        $this->line("URL: {$store->url}");
        $this->line("AI Mode: " . ($forceAI ? 'Forced' : 'Auto'));
        $this->newLine();

        // Temporarily disable scraper config if AI mode is forced
        $originalConfig = $store->scraper_config;
        if ($forceAI) {
            $store->scraper_config = null;
            $this->warn("⚠️  Forcing AI-based scraping (ignoring existing config)");
            $this->newLine();
        }

        try {
            // Start scraping
            $this->info("🔄 Starting scrape...");
            $log = $scraper->scrapeStore($store);

            // Restore config
            $store->scraper_config = $originalConfig;

            // Display results
            $this->newLine();
            if ($log->status === 'success') {
                $this->info("✓ Scrape completed successfully!");
                $this->newLine();

                // Show statistics
                $this->table(
                    ['Metric', 'Value'],
                    [
                        ['Products Found', $log->products_found],
                        ['Products Created', $log->products_created],
                        ['Products Updated', $log->products_updated],
                        ['Duration', $log->duration . ' seconds'],
                    ]
                );

                // Show sample products
                if ($log->products_found > 0) {
                    $this->newLine();
                    $this->info("Sample Products (showing up to {$limit}):");
                    $this->newLine();

                    $products = $store->products()
                        ->where('scraped_at', '>=', $log->started_at)
                        ->limit($limit)
                        ->get();

                    foreach ($products as $product) {
                        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
                        $this->line("<fg=cyan>Name:</> {$product->name}");
                        if ($product->price) {
                            $this->line("<fg=yellow>Price:</> €{$product->price}");
                        }
                        $this->line("<fg=green>Waterproof:</> " . ($product->is_waterproof ? 'Yes' : 'No'));
                        if ($product->is_waterproof) {
                            $this->line("<fg=green>Rating:</> {$product->waterproof_rating}/10");
                        }
                        $this->line("<fg=blue>Type:</> {$product->product_type}");
                        if ($product->url) {
                            $this->line("<fg=gray>URL:</> {$product->url}");
                        }
                    }
                    $this->newLine();
                }
            } else {
                $this->error("✗ Scrape failed!");
                $this->error("Error: {$log->error_message}");
            }

        } catch (\Exception $e) {
            // Restore config on error
            $store->scraper_config = $originalConfig;

            $this->error("✗ Test failed!");
            $this->error("Error: {$e->getMessage()}");
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Show list of available stores
     */
    protected function showAvailableStores()
    {
        $this->info("Available stores:");
        $this->newLine();

        $stores = Store::where('is_active', true)->get();

        if ($stores->isEmpty()) {
            $this->warn("No active stores found. Please seed the database first.");
            $this->line("Run: php artisan db:seed --class=StoreSeeder");
            return;
        }

        $tableData = $stores->map(function ($store) {
            return [
                $store->code,
                $store->name,
                $store->scraper_config ? '✓' : '✗ (will use AI)',
                $store->last_scraped_at ? $store->last_scraped_at->diffForHumans() : 'Never',
            ];
        })->toArray();

        $this->table(
            ['Code', 'Name', 'Has Config', 'Last Scraped'],
            $tableData
        );

        $this->newLine();
        $this->line("Usage: php artisan scraper:test {store_code}");
        $this->line("Example: php artisan scraper:test sportland_lt");
        $this->line("Force AI mode: php artisan scraper:test sportland_lt --ai");
    }
}
