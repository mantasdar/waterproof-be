<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Gender;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class NewProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = Store::all();

        if ($stores->isEmpty()) {
            $this->command->error('No stores found! Please run StoreSeeder first.');
            return;
        }

        // Get categories
        $jacketsCategory = Category::where('slug', 'jackets')->first();
        $skiShellsCategory = Category::where('slug', 'ski-shells')->first();

        // Get genders
        $mensGender = Gender::where('slug', 'mens')->first();
        $womensGender = Gender::where('slug', 'womens')->first();
        $unisexGender = Gender::where('slug', 'unisex')->first();

        // Product 1: Regatta Lyle IV Jacket (from products.json)
        $product1 = Product::create([
            'name' => 'Regatta Lyle IV Waterproof & Breathable Jacket Mens',
            'description' => 'Waterproof and breathable men\'s jacket from Regatta, ideal for outdoor activities and protection from rain and wind. Features Isotex 5000 fabric, taped seams, mesh lining, and packs away into its own bag.',
            'brand' => 'Regatta',
            'model' => 'Lyle IV',
            'category_id' => $jacketsCategory?->id,
            'gender_id' => $mensGender?->id,
            'product_type' => 'jacket',
            'features' => [
                'Waterproof Isotex 5000 fabric',
                'Breathable (5,000g/m2/24hrs)',
                'Taped seams',
                'Mesh lined',
                'Concealed adjustable hood',
                '2 zipped lower pockets',
                'Packaway into belt bag',
                'Reflective trim',
                'Durable water repellent finish',
            ],
            'material' => '100% Polyamide',
            'weight' => '450g',
            'is_waterproof' => true,
            'waterproof_rating' => 8,
            'country' => 'Lithuania (and international)',
        ]);

        // Attach to multiple stores with different prices
        $sportland = $stores->where('code', 'sportland_lt')->first();
        $decathlon = $stores->where('code', 'decathlon_lt')->first();
        $varle = $stores->where('code', 'varle_lt')->first();

        if ($sportland) {
            $product1->stores()->attach($sportland->id, [
                'external_id' => 'REGATTA-LYLE-IV-' . uniqid(),
                'price' => 26.40,
                'currency' => 'EUR',
                'original_price' => 84.00,
                'discount_percentage' => 69,
                'url' => 'https://www.sportland.lt/mens/clothing/jackets-and-coats/regatta-lyle-iv',
                'image_url' => 'https://placehold.co/600x400/007BFF/white?text=Regatta+Lyle+IV',
                'sizes_available' => json_encode(['L', '3XL']),
                'colors_available' => json_encode(['Navy', 'Black']),
                'availability' => 'in_stock',
                'delivery_info' => 'Fast delivery throughout Lithuania',
                'scraped_at' => Carbon::now(),
            ]);
        }

        if ($decathlon) {
            $product1->stores()->attach($decathlon->id, [
                'external_id' => 'REGATTA-LYLE-' . uniqid(),
                'price' => 35.99,
                'currency' => 'EUR',
                'original_price' => null,
                'discount_percentage' => null,
                'url' => 'https://www.decathlon.lt/regatta-lyle-iv-jacket',
                'image_url' => 'https://placehold.co/600x400/28A745/white?text=Regatta+Jacket',
                'sizes_available' => json_encode(['S', 'M', 'L', 'XL', '2XL']),
                'colors_available' => json_encode(['Navy', 'Red', 'Gray']),
                'availability' => 'in_stock',
                'delivery_info' => 'Available for pickup or delivery',
                'scraped_at' => Carbon::now(),
            ]);
        }

        if ($varle) {
            $product1->stores()->attach($varle->id, [
                'external_id' => 'REG-LYLE-' . uniqid(),
                'price' => 42.50,
                'currency' => 'EUR',
                'original_price' => 84.00,
                'discount_percentage' => 49,
                'url' => 'https://www.varle.lt/regatta-lyle-waterproof-jacket',
                'image_url' => 'https://placehold.co/600x400/DC3545/white?text=Regatta+Varle',
                'sizes_available' => json_encode(['M', 'L', 'XL']),
                'colors_available' => json_encode(['Navy']),
                'availability' => 'in_stock',
                'delivery_info' => 'Free delivery on orders over 20 EUR',
                'scraped_at' => Carbon::now(),
            ]);
        }

        // Product 2: Karrimor St Moritz 2 Snow Boots (from products.json)
        $product2 = Product::create([
            'name' => 'Karrimor St Moritz 2 Womens Snow Boots',
            'description' => 'Waterproof winter snow boots for women from Karrimor. Perfect for cold weather, snow, and wet conditions. Features high cut ankle collar, lace fastening, lightweight insulation, and Dynagrip outsole for traction.',
            'brand' => 'Karrimor',
            'model' => 'St Moritz 2',
            'category_id' => $skiShellsCategory?->id,
            'gender_id' => $womensGender?->id,
            'product_type' => 'shoes',
            'features' => [
                'Waterproof construction',
                'Weathertite technology',
                'High cut ankle collar',
                'Lace up fastening',
                'Padded ankle collar',
                'Faux fur lining for warmth',
                'Lightweight insulation',
                'EVA insole',
                'Dynagrip outsole',
                'Frame Flex Chassis',
                'Breathable mesh lining',
                'Pull tab to heel',
            ],
            'material' => [
                'upper' => 'Breathable mesh/Synthetic',
                'inner' => 'Textile/Mesh',
                'sole' => 'EVA, Rubber',
            ],
            'weight' => 'Mid-calf',
            'is_waterproof' => true,
            'waterproof_rating' => 9,
            'country' => 'Lithuania (and international)',
        ]);

        if ($sportland) {
            $product2->stores()->attach($sportland->id, [
                'external_id' => 'KARR-STMORITZ-' . uniqid(),
                'price' => 32.40,
                'currency' => 'EUR',
                'original_price' => 107.99,
                'discount_percentage' => 70,
                'url' => 'https://www.sportland.lt/skiing/snow-boots/karrimor-st-moritz',
                'image_url' => 'https://placehold.co/600x400/6C757D/white?text=Karrimor+Boots',
                'sizes_available' => json_encode(['4 (37)', '5 (38)', '6 (39)', '7 (40)', '8 (41)']),
                'colors_available' => json_encode(['Black', 'Brown']),
                'availability' => 'in_stock',
                'delivery_info' => 'Fast delivery throughout Lithuania',
                'scraped_at' => Carbon::now(),
            ]);
        }

        $pigu = $stores->where('code', 'pigu_lt')->first();
        if ($pigu) {
            $product2->stores()->attach($pigu->id, [
                'external_id' => 'KARR-STM2-' . uniqid(),
                'price' => 45.99,
                'currency' => 'EUR',
                'original_price' => 89.99,
                'discount_percentage' => 49,
                'url' => 'https://pigu.lt/karrimor-st-moritz-snow-boots',
                'image_url' => 'https://placehold.co/600x400/FFC107/white?text=Karrimor+Pigu',
                'sizes_available' => json_encode(['5 (38)', '6 (39)', '7 (40)']),
                'colors_available' => json_encode(['Black']),
                'availability' => 'in_stock',
                'delivery_info' => 'Delivery within 1-3 business days',
                'scraped_at' => Carbon::now(),
            ]);
        }

        // Product 3: Gore-Tex Pro Waterproof Jacket
        $product3 = Product::create([
            'name' => 'Gore-Tex Pro Waterproof Jacket',
            'description' => 'Professional waterproof jacket with Gore-Tex Pro membrane. 28000mm waterproof rating, fully sealed seams. Perfect for extreme weather conditions.',
            'brand' => 'The North Face',
            'model' => 'Summit Series',
            'category_id' => $jacketsCategory?->id,
            'gender_id' => $unisexGender?->id,
            'product_type' => 'jacket',
            'features' => [
                'Gore-Tex Pro 3-layer membrane',
                '28000mm waterproof rating',
                'Fully taped seams',
                'Pit zips for ventilation',
                'Helmet-compatible hood',
                'Multiple secure pockets',
                'Adjustable cuffs and hem',
            ],
            'material' => 'Gore-Tex Pro 3L',
            'weight' => '620g',
            'is_waterproof' => true,
            'waterproof_rating' => 10,
            'country' => 'Lithuania',
        ]);

        if ($sportland) {
            $product3->stores()->attach($sportland->id, [
                'external_id' => 'TNF-GORETEX-PRO-' . uniqid(),
                'price' => 349.99,
                'currency' => 'EUR',
                'original_price' => 449.99,
                'discount_percentage' => 22,
                'url' => 'https://www.sportland.lt/the-north-face-goretex-pro',
                'image_url' => 'https://placehold.co/600x400/007BFF/white?text=Gore-Tex+Pro',
                'sizes_available' => json_encode(['S', 'M', 'L', 'XL', 'XXL']),
                'colors_available' => json_encode(['Black', 'Red']),
                'availability' => 'in_stock',
                'delivery_info' => 'Free delivery on orders over 50 EUR',
                'scraped_at' => Carbon::now(),
            ]);
        }

        if ($varle) {
            $product3->stores()->attach($varle->id, [
                'external_id' => 'TNF-GTX-PRO-' . uniqid(),
                'price' => 369.00,
                'currency' => 'EUR',
                'original_price' => 449.99,
                'discount_percentage' => 18,
                'url' => 'https://www.varle.lt/the-north-face-summit-goretex',
                'image_url' => 'https://placehold.co/600x400/17A2B8/white?text=TNF+Summit',
                'sizes_available' => json_encode(['M', 'L', 'XL']),
                'colors_available' => json_encode(['Black']),
                'availability' => 'in_stock',
                'delivery_info' => 'Express delivery available',
                'scraped_at' => Carbon::now(),
            ]);
        }

        $this->command->info('Sample products with multiple stores seeded successfully!');
        $this->command->info('Created 3 products across multiple stores');
    }
}
