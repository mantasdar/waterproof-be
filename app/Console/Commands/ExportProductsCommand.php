<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExportProductsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:export
                            {--waterproof-only : Export only waterproof products}
                            {--in-stock-only : Export only in-stock products}
                            {--type= : Filter by product type (jacket,pants,shoes,accessories)}
                            {--format=json : Export format (json,csv)}
                            {--output= : Output file path (default: storage/app/public/products.json)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export products to JSON file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Exporting products...');

        // Build query
        $query = Product::with('store');

        if ($this->option('waterproof-only')) {
            $query->where('is_waterproof', true);
        }

        if ($this->option('in-stock-only')) {
            $query->where('in_stock', true);
        }

        if ($type = $this->option('type')) {
            $query->where('product_type', $type);
        }

        $products = $query->get();

        if ($products->isEmpty()) {
            $this->warn('No products found with the specified filters!');
            return 1;
        }

        $this->info("Found {$products->count()} products");

        // Transform data
        $data = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'currency' => $product->currency,
                'original_price' => $product->original_price,
                'discount_percentage' => $product->discountPercentage(),
                'url' => $product->url,
                'image_url' => $product->image_url,
                'category' => $product->category,
                'product_type' => $product->product_type,
                'is_waterproof' => $product->is_waterproof,
                'waterproof_rating' => $product->waterproof_rating,
                'sizes_available' => $product->sizes_available,
                'colors_available' => $product->colors_available,
                'in_stock' => $product->in_stock,
                'store' => [
                    'name' => $product->store->name,
                    'code' => $product->store->code,
                    'country' => $product->store->country,
                ],
                'scraped_at' => $product->scraped_at?->toIso8601String(),
                'updated_at' => $product->updated_at->toIso8601String(),
            ];
        });

        // Determine output file
        $defaultPath = 'public/products.json';
        $outputPath = $this->option('output') ?? $defaultPath;

        // Export based on format
        $format = $this->option('format');

        if ($format === 'json') {
            $json = json_encode([
                'generated_at' => now()->toIso8601String(),
                'total_products' => $data->count(),
                'filters' => [
                    'waterproof_only' => $this->option('waterproof-only') ?? false,
                    'in_stock_only' => $this->option('in-stock-only') ?? false,
                    'type' => $this->option('type'),
                ],
                'products' => $data,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            Storage::put($outputPath, $json);
        } elseif ($format === 'csv') {
            $csvPath = str_replace('.json', '.csv', $outputPath);
            $this->exportToCsv($data, $csvPath);
            $outputPath = $csvPath;
        }

        $fullPath = Storage::path($outputPath);
        $this->info("✓ Products exported successfully!");
        $this->comment("File: {$fullPath}");

        // Also create a public link
        if (str_starts_with($outputPath, 'public/')) {
            $publicUrl = Storage::url($outputPath);
            $this->comment("Public URL: {$publicUrl}");
        }

        return 0;
    }

    /**
     * Export data to CSV format
     */
    protected function exportToCsv($data, string $path): void
    {
        $csv = fopen('php://temp', 'r+');

        // Write headers
        $headers = ['ID', 'Name', 'Price', 'Currency', 'Original Price', 'Discount %', 'Type', 'Waterproof', 'Rating', 'In Stock', 'Store', 'URL'];
        fputcsv($csv, $headers);

        // Write data
        foreach ($data as $product) {
            fputcsv($csv, [
                $product['id'],
                $product['name'],
                $product['price'],
                $product['currency'],
                $product['original_price'],
                $product['discount_percentage'],
                $product['product_type'],
                $product['is_waterproof'] ? 'Yes' : 'No',
                $product['waterproof_rating'],
                $product['in_stock'] ? 'Yes' : 'No',
                $product['store']['name'],
                $product['url'],
            ]);
        }

        rewind($csv);
        $csvContent = stream_get_contents($csv);
        fclose($csv);

        Storage::put($path, $csvContent);
    }
}
