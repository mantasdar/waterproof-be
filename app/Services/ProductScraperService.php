<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use App\Models\ScrapeLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;
use Carbon\Carbon;

class ProductScraperService
{
    protected AIProductExtractor $aiExtractor;
    protected int $startTime;

    public function __construct(AIProductExtractor $aiExtractor)
    {
        $this->aiExtractor = $aiExtractor;
    }

    /**
     * Scrape products from a store
     *
     * @param Store $store
     * @return ScrapeLog
     */
    public function scrapeStore(Store $store): ScrapeLog
    {
        $this->startTime = time();

        // Create scrape log
        $log = ScrapeLog::create([
            'store_id' => $store->id,
            'status' => 'started',
        ]);

        try {
            Log::info("Starting scrape for store: {$store->name}");

            $config = $store->scraper_config;
            $products = [];

            if ($config && isset($config['type'])) {
                switch ($config['type']) {
                    case 'product_list':
                        $products = $this->scrapeProductList($store, $config);
                        break;
                    case 'search_results':
                        $products = $this->scrapeSearchResults($store, $config);
                        break;
                    case 'api':
                        $products = $this->scrapeAPI($store, $config);
                        break;
                    default:
                        throw new \Exception("Unknown scraper type: {$config['type']}");
                }
            } else {
                // Default: try to scrape using AI
                $products = $this->scrapeWithAI($store);
            }

            // Save products to database
            $stats = $this->saveProducts($store, $products);

            // Update store last scraped time
            $store->update(['last_scraped_at' => Carbon::now()]);

            // Mark log as success
            $duration = time() - $this->startTime;
            $log->markAsSuccess(
                count($products),
                $stats['created'],
                $stats['updated'],
                $duration
            );

            Log::info("Scrape completed for {$store->name}", [
                'found' => count($products),
                'created' => $stats['created'],
                'updated' => $stats['updated'],
            ]);

            return $log;

        } catch (\Exception $e) {
            $duration = time() - $this->startTime;
            $log->markAsFailed($e->getMessage(), $duration);

            Log::error("Scrape failed for {$store->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $log;
        }
    }

    /**
     * Scrape products from a product listing page
     */
    protected function scrapeProductList(Store $store, array $config): array
    {
        $products = [];
        $url = $config['url'] ?? $store->url;

        $response = Http::timeout(30)
            ->withHeaders($this->getHeaders())
            ->get($url);

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch URL: {$url}");
        }

        $html = $response->body();
        $crawler = new Crawler($html);

        // Get product links using CSS selector
        $productSelector = $config['product_selector'] ?? 'a[href*="/product/"]';
        $links = $crawler->filter($productSelector)->each(function (Crawler $node) {
            return $node->attr('href');
        });

        // Limit number of products to scrape
        $maxProducts = $config['max_products'] ?? 50;
        $links = array_slice(array_unique($links), 0, $maxProducts);

        Log::info("Found " . count($links) . " product links for {$store->name}");

        // Scrape each product page
        foreach ($links as $link) {
            try {
                $productUrl = $this->normalizeUrl($link, $store->url);
                $product = $this->scrapeProductPage($productUrl, $store);

                if ($product) {
                    $products[] = $product;
                }

                // Rate limiting
                sleep(1);

            } catch (\Exception $e) {
                Log::warning("Failed to scrape product: {$link}", [
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }

        return $products;
    }

    /**
     * Scrape products from search results
     */
    protected function scrapeSearchResults(Store $store, array $config): array
    {
        $products = [];
        $searchUrl = $config['search_url'] ?? $store->url;
        $keywords = $config['keywords'] ?? ['waterproof', 'nepermirkamas'];

        foreach ($keywords as $keyword) {
            try {
                $url = str_replace('{keyword}', urlencode($keyword), $searchUrl);

                $response = Http::timeout(30)
                    ->withHeaders($this->getHeaders())
                    ->get($url);

                if (!$response->successful()) {
                    continue;
                }

                $html = $response->body();
                // Extract products using AI
                $extracted = $this->extractProductsFromHtml($html, $url, $store);
                $products = array_merge($products, $extracted);

                sleep(2); // Rate limiting

            } catch (\Exception $e) {
                Log::warning("Search failed for keyword: {$keyword}", [
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }

        return $products;
    }

    /**
     * Scrape products from API endpoint
     */
    protected function scrapeAPI(Store $store, array $config): array
    {
        $apiUrl = $config['api_url'] ?? throw new \Exception('API URL not configured');

        $response = Http::timeout(30)->get($apiUrl);

        if (!$response->successful()) {
            throw new \Exception("API request failed: {$apiUrl}");
        }

        $data = $response->json();

        // Transform API data to our format
        return collect($data['products'] ?? $data)
            ->map(function ($item) use ($store) {
                return $this->transformAPIProduct($item, $store);
            })
            ->filter()
            ->toArray();
    }

    /**
     * Scrape using pure AI (when no config available)
     */
    protected function scrapeWithAI(Store $store): array
    {
        $response = Http::timeout(30)
            ->withHeaders($this->getHeaders())
            ->get($store->url);

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch store URL");
        }

        return $this->extractProductsFromHtml($response->body(), $store->url, $store);
    }

    /**
     * Scrape individual product page
     */
    protected function scrapeProductPage(string $url, Store $store): ?array
    {
        $response = Http::timeout(30)
            ->withHeaders($this->getHeaders())
            ->get($url);

        if (!$response->successful()) {
            return null;
        }

        $html = $response->body();

        // Use AI to extract product data
        $productData = $this->aiExtractor->extractProductFromHtml($html, $url, $store->name);

        if (!$productData) {
            return null;
        }

        // Analyze if product is waterproof
        $analysis = $this->aiExtractor->analyzeWaterproofing(
            $productData['name'],
            $productData['description'] ?? ''
        );

        return array_merge($productData, [
            'url' => $url,
            'is_waterproof' => $analysis['is_waterproof'],
            'waterproof_rating' => $analysis['waterproof_rating'],
            'product_type' => $analysis['product_type'],
            'raw_data' => [
                'analysis' => $analysis,
                'scraped_at' => now()->toDateTimeString(),
            ],
        ]);
    }

    /**
     * Extract multiple products from HTML using AI
     */
    protected function extractProductsFromHtml(string $html, string $url, Store $store): array
    {
        $crawler = new Crawler($html);

        // Try to find product cards/items using common patterns
        $selectors = [
            'article.product',
            'div.product-item',
            'div.product-card',
            '[data-product-id]',
            'li.product',
        ];

        $productNodes = [];
        foreach ($selectors as $selector) {
            $nodes = $crawler->filter($selector);
            if ($nodes->count() > 0) {
                $productNodes = $nodes;
                break;
            }
        }

        if (count($productNodes) === 0) {
            Log::info("No product nodes found, trying full page extraction");
            // Try full page extraction
            $product = $this->aiExtractor->extractProductFromHtml($html, $url, $store->name);
            return $product ? [$product] : [];
        }

        // Extract each product
        $products = [];
        $productNodes->each(function (Crawler $node) use (&$products, $url, $store) {
            try {
                $productHtml = $node->html();
                $product = $this->aiExtractor->extractProductFromHtml($productHtml, $url, $store->name);

                if ($product) {
                    $products[] = $product;
                }
            } catch (\Exception $e) {
                Log::debug("Failed to extract product node", ['error' => $e->getMessage()]);
            }
        });

        return $products;
    }

    /**
     * Save scraped products to database
     */
    protected function saveProducts(Store $store, array $products): array
    {
        $created = 0;
        $updated = 0;

        foreach ($products as $productData) {
            try {
                // Generate external ID from URL if not provided
                $externalId = $productData['external_id'] ?? md5($productData['url']);

                $product = Product::updateOrCreate(
                    [
                        'store_id' => $store->id,
                        'external_id' => $externalId,
                    ],
                    array_merge($productData, [
                        'scraped_at' => Carbon::now(),
                    ])
                );

                if ($product->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }

            } catch (\Exception $e) {
                Log::error("Failed to save product", [
                    'error' => $e->getMessage(),
                    'product' => $productData['name'] ?? 'unknown',
                ]);
            }
        }

        return compact('created', 'updated');
    }

    /**
     * Transform API product data to our format
     */
    protected function transformAPIProduct(array $item, Store $store): ?array
    {
        // This is a generic transformer - should be customized per API
        return [
            'external_id' => $item['id'] ?? null,
            'name' => $item['name'] ?? $item['title'] ?? null,
            'description' => $item['description'] ?? null,
            'price' => $item['price'] ?? null,
            'original_price' => $item['original_price'] ?? $item['compare_at_price'] ?? null,
            'url' => $item['url'] ?? $item['link'] ?? null,
            'image_url' => $item['image'] ?? $item['image_url'] ?? null,
            'in_stock' => $item['in_stock'] ?? $item['available'] ?? true,
        ];
    }

    /**
     * Normalize URL to absolute
     */
    protected function normalizeUrl(string $url, string $baseUrl): string
    {
        if (str_starts_with($url, 'http')) {
            return $url;
        }

        if (str_starts_with($url, '/')) {
            $parsed = parse_url($baseUrl);
            return $parsed['scheme'] . '://' . $parsed['host'] . $url;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
    }

    /**
     * Get HTTP headers for requests
     */
    protected function getHeaders(): array
    {
        return [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language' => 'lt-LT,lt;q=0.9,en-US;q=0.8,en;q=0.7',
        ];
    }
}
