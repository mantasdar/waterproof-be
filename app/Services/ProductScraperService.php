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
    protected OpenAIService $openai;
    protected int $startTime;

    public function __construct(AIProductExtractor $aiExtractor, OpenAIService $openai)
    {
        $this->aiExtractor = $aiExtractor;
        $this->openai = $openai;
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

            // if ($config && isset($config['type'])) {
            //     switch ($config['type']) {
            //         case 'product_list':
            //             $products = $this->scrapeProductList($store, $config);
            //             break;
            //         case 'search_results':
            //             $products = $this->scrapeSearchResults($store, $config);
            //             break;
            //         case 'api':
            //             $products = $this->scrapeAPI($store, $config);
            //             break;
            //         default:
            //             throw new \Exception("Unknown scraper type: {$config['type']}");
            //     }
            // } else {
            // Default: try to scrape using AI
            $products = $this->scrapeWithAI($store);
            // }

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
        $keywords = $config['keywords'] ?? ['waterproof', 'neperslampamas'];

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
     * This method intelligently discovers and scrapes products using OpenAI
     */
    protected function scrapeWithAI(Store $store): array
    {
        Log::info("Using AI-based scraping for {$store->name}");

        // Fetch the homepage
        $response = Http::timeout(30)
            ->withHeaders($this->getHeaders())
            ->get($store->url);

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch store URL");
        }

        $html = $response->body();

        // First, try to discover product listing URLs using AI
        $productUrls = $this->discoverProductUrls($html, $store);

        if (empty($productUrls)) {
            Log::info("No product URLs discovered, trying direct extraction from homepage");
            // Fallback: try to extract products directly from homepage
            return $this->extractProductsFromHtml($html, $store->url, $store);
        }

        // Scrape products from discovered URLs
        $allProducts = [];
        $maxUrls = min(count($productUrls), 3); // Limit to 3 URLs to avoid excessive scraping

        for ($i = 0; $i < $maxUrls; $i++) {
            try {
                $url = $productUrls[$i];
                Log::info("Scraping discovered URL: {$url}");

                $productResponse = Http::timeout(30)
                    ->withHeaders($this->getHeaders())
                    ->get($url);

                if ($productResponse->successful()) {
                    $products = $this->extractProductsFromHtml(
                        $productResponse->body(),
                        $url,
                        $store
                    );
                    $allProducts = array_merge($allProducts, $products);
                }

                sleep(2); // Rate limiting
            } catch (\Exception $e) {
                Log::warning("Failed to scrape discovered URL", [
                    'url' => $url ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $allProducts;
    }

    /**
     * Use AI to discover product listing URLs from homepage
     */
    protected function discoverProductUrls(string $html, Store $store): array
    {
        try {
            // Clean and truncate HTML
            $cleanHtml = $this->cleanHtmlForAI($html);

            $prompt = <<<PROMPT
Analyze this e-commerce website homepage and identify URLs where waterproof products might be listed.

Store: {$store->name}
Base URL: {$store->url}

HTML Content:
{$cleanHtml}

Look for:
- Category pages for clothing, footwear
- Search result pages
- Product listing pages
- Waterproof/weather protection sections

Return JSON with this structure:
{
  "product_urls": [
    "https://example.com/outdoor-gear",
    "https://example.com/waterproof-jackets"
  ],
}

Rules:
- Return only full, valid URLs that likely contain product listings
- Prioritize URLs related to waterproof products
- Maximum 5 URLs
- If you cannot find any suitable URLs, return empty array
PROMPT;

            $systemPrompt = 'You are an expert at analyzing e-commerce websites and identifying product listing pages. Return valid JSON only.';

            $messages = [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $prompt],
            ];

            $response = $this->openai->chatJson($messages);

            if ($response && isset($response['product_urls'])) {
                Log::info("AI discovered URLs", [
                    'count' => count($response['product_urls']),
                    'reasoning' => $response['reasoning'] ?? 'N/A'
                ]);
                return $response['product_urls'];
            }

            return [];
        } catch (\Exception $e) {
            Log::error("Failed to discover product URLs with AI", [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Clean HTML for AI processing to reduce token usage
     */
    protected function cleanHtmlForAI(string $html): string
    {
        // Remove scripts and styles
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);

        // Remove comments
        $html = preg_replace('/<!--(.|\s)*?-->/', '', $html);

        // Remove excessive whitespace
        $html = preg_replace('/\s+/', ' ', $html);

        // Truncate to reasonable size (about 15000 characters)
        return substr(trim($html), 0, 15000);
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

        return $this->extractAndAnalyzeProduct($response->body(), $url, $store);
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
            $product = $this->extractAndAnalyzeProduct($html, $url, $store);
            return $product ? [$product] : [];
        }

        // Extract each product with waterproof analysis
        $products = [];
        $productNodes->each(function (Crawler $node) use (&$products, $url, $store) {
            try {
                $productHtml = $node->html();
                $product = $this->extractAndAnalyzeProduct($productHtml, $url, $store);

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
     * Extract product data and analyze waterproofing
     */
    protected function extractAndAnalyzeProduct(string $html, string $url, Store $store): ?array
    {
        // Extract product data using AI
        $productData = $this->aiExtractor->extractProductFromHtml($html, $url, $store->name);

        if (!$productData) {
            return null;
        }

        // Analyze if product is waterproof
        $analysis = $this->aiExtractor->analyzeWaterproofing(
            $productData['name'] ?? '',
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
