<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Log;

class AIProductExtractor
{
    protected string $model;

    public function __construct()
    {
        $this->model = config('scraper.ai_model', 'gpt-4o-mini');
    }

    /**
     * Extract product data from HTML using AI
     *
     * @param string $html The HTML content of the product page
     * @param string $url The URL of the product page
     * @param string $storeName The name of the store
     * @return array|null Extracted product data or null if failed
     */
    public function extractProductFromHtml(string $html, string $url, string $storeName): ?array
    {
        try {
            $prompt = $this->buildExtractionPrompt($html, $url, $storeName);

            $response = OpenAI::chat()->create([
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert at extracting product information from e-commerce websites. You must return valid JSON only.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $response->choices[0]->message->content;
            $data = json_decode($content, true);

            if (!$data) {
                Log::error('AI failed to return valid JSON', ['response' => $content]);
                return null;
            }

            return $this->normalizeExtractedData($data);

        } catch (\Exception $e) {
            Log::error('AI extraction failed', [
                'error' => $e->getMessage(),
                'url' => $url,
            ]);
            return null;
        }
    }

    /**
     * Analyze if a product is actually waterproof based on description
     *
     * @param string $name Product name
     * @param string $description Product description
     * @return array Analysis results with is_waterproof and rating
     */
    public function analyzeWaterproofing(string $name, string $description): array
    {
        try {
            $prompt = <<<PROMPT
Analyze this product and determine if it's truly waterproof (not just water-resistant).

Product Name: {$name}
Description: {$description}

Please analyze and return JSON with:
{
  "is_waterproof": true/false,
  "waterproof_rating": 0-10 (0=not waterproof, 10=fully waterproof),
  "evidence": "brief explanation of why",
  "product_type": "jacket|pants|shoes|accessories|other"
}

Guidelines:
- "Waterproof" means fully protects against water (10000mm+ rating, sealed seams, etc.)
- "Water-resistant" or "splash-proof" is NOT fully waterproof (rating < 7)
- Look for technical specs like "10000mm", "Gore-Tex", "sealed seams", etc.
PROMPT;

            $response = OpenAI::chat()->create([
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an outdoor gear expert who understands waterproof ratings and technical specifications.'],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
            ]);

            $content = $response->choices[0]->message->content;
            $analysis = json_decode($content, true);

            return [
                'is_waterproof' => $analysis['is_waterproof'] ?? false,
                'waterproof_rating' => $analysis['waterproof_rating'] ?? 0,
                'product_type' => $analysis['product_type'] ?? 'other',
                'evidence' => $analysis['evidence'] ?? '',
            ];

        } catch (\Exception $e) {
            Log::error('Waterproof analysis failed', ['error' => $e->getMessage()]);

            // Fallback to simple keyword matching
            return $this->fallbackWaterproofCheck($name, $description);
        }
    }

    /**
     * Build the prompt for extracting product data from HTML
     */
    protected function buildExtractionPrompt(string $html, string $url, string $storeName): string
    {
        // Clean and truncate HTML to avoid token limits
        $cleanHtml = $this->cleanHtml($html);
        $truncatedHtml = substr($cleanHtml, 0, 15000);

        return <<<PROMPT
Extract product information from this e-commerce page HTML.

Store: {$storeName}
URL: {$url}

HTML Content:
{$truncatedHtml}

Extract and return JSON with these fields:
{
  "name": "Product name",
  "description": "Full product description",
  "price": 99.99,
  "original_price": 149.99 (if on sale, otherwise null),
  "image_url": "URL of main product image",
  "category": "Product category from the site",
  "sizes_available": ["S", "M", "L", "XL"],
  "colors_available": ["Black", "Blue"],
  "in_stock": true/false
}

Rules:
- Extract ACTUAL data from the HTML, don't make up information
- Price should be a number without currency symbols
- If product is out of stock, set in_stock to false
- If information is not available, use null
- Return ONLY the JSON, no additional text
PROMPT;
    }

    /**
     * Clean HTML to reduce token usage
     */
    protected function cleanHtml(string $html): string
    {
        // Remove scripts and styles
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);

        // Remove comments
        $html = preg_replace('/<!--(.|\s)*?-->/', '', $html);

        // Remove excessive whitespace
        $html = preg_replace('/\s+/', ' ', $html);

        return trim($html);
    }

    /**
     * Normalize the extracted data to match our database schema
     */
    protected function normalizeExtractedData(array $data): array
    {
        return [
            'name' => $data['name'] ?? 'Unknown Product',
            'description' => $data['description'] ?? null,
            'price' => isset($data['price']) ? (float) $data['price'] : null,
            'original_price' => isset($data['original_price']) ? (float) $data['original_price'] : null,
            'image_url' => $data['image_url'] ?? null,
            'category' => $data['category'] ?? null,
            'sizes_available' => $data['sizes_available'] ?? null,
            'colors_available' => $data['colors_available'] ?? null,
            'in_stock' => $data['in_stock'] ?? true,
        ];
    }

    /**
     * Fallback waterproof check using keywords
     */
    protected function fallbackWaterproofCheck(string $name, string $description): array
    {
        $text = strtolower($name . ' ' . $description);

        $waterproofKeywords = ['waterproof', 'nepermirkamas', 'gore-tex', 'sealed seam', 'hermētisks'];
        $resistantKeywords = ['water-resistant', 'splash-proof', 'ūdensizturīgs'];

        $isWaterproof = false;
        $rating = 0;

        foreach ($waterproofKeywords as $keyword) {
            if (str_contains($text, $keyword)) {
                $isWaterproof = true;
                $rating = 7;
                break;
            }
        }

        // Check for technical specs
        if (preg_match('/(\d+)mm/', $text, $matches)) {
            $mm = (int) $matches[1];
            if ($mm >= 10000) {
                $isWaterproof = true;
                $rating = 9;
            } elseif ($mm >= 5000) {
                $isWaterproof = true;
                $rating = 6;
            }
        }

        // Determine product type
        $productType = 'other';
        if (str_contains($text, 'jacket') || str_contains($text, 'striukė') || str_contains($text, 'jaka')) {
            $productType = 'jacket';
        } elseif (str_contains($text, 'pants') || str_contains($text, 'kelnės') || str_contains($text, 'bikses')) {
            $productType = 'pants';
        } elseif (str_contains($text, 'shoes') || str_contains($text, 'batai') || str_contains($text, 'apavi')) {
            $productType = 'shoes';
        }

        return [
            'is_waterproof' => $isWaterproof,
            'waterproof_rating' => $rating,
            'product_type' => $productType,
            'evidence' => 'Fallback keyword analysis',
        ];
    }
}
