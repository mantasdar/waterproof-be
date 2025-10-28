<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class ProductSeeder extends Seeder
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

        $products = [
            // Jackets
            [
                'name' => 'Gore-Tex Pro Waterproof Jacket',
                'description' => 'Professional waterproof jacket with Gore-Tex Pro membrane. 28000mm waterproof rating, fully sealed seams. Perfect for extreme weather conditions.',
                'price' => 349.99,
                'original_price' => 449.99,
                'url' => 'https://www.sportland.lt/product/goretex-pro-jacket',
                'image_url' => 'https://placehold.co/600x400/007BFF/white?text=Gore-Tex+Jacket',
                'category' => 'Outdoor Jackets',
                'product_type' => 'jacket',
                'is_waterproof' => true,
                'waterproof_rating' => 10,
                'sizes_available' => ['S', 'M', 'L', 'XL', 'XXL'],
                'colors_available' => ['Black', 'Navy Blue', 'Dark Green'],
                'in_stock' => true,
            ],
            [
                'name' => 'Columbia Omni-Tech Rain Jacket',
                'description' => 'Waterproof breathable rain jacket with Omni-Tech technology. 10000mm waterproof rating, adjustable hood.',
                'price' => 129.99,
                'original_price' => null,
                'url' => 'https://www.decathlon.lt/product/columbia-rain-jacket',
                'image_url' => 'https://placehold.co/600x400/28A745/white?text=Columbia+Jacket',
                'category' => 'Rain Jackets',
                'product_type' => 'jacket',
                'is_waterproof' => true,
                'waterproof_rating' => 8,
                'sizes_available' => ['M', 'L', 'XL'],
                'colors_available' => ['Red', 'Blue'],
                'in_stock' => true,
            ],
            [
                'name' => 'The North Face DryVent Jacket',
                'description' => 'Lightweight waterproof jacket with DryVent 2.5L technology. Great for hiking and everyday use.',
                'price' => 189.99,
                'original_price' => 219.99,
                'url' => 'https://www.varle.lt/product/tnf-dryvent-jacket',
                'image_url' => 'https://placehold.co/600x400/DC3545/white?text=North+Face+Jacket',
                'category' => 'Hiking Jackets',
                'product_type' => 'jacket',
                'is_waterproof' => true,
                'waterproof_rating' => 8,
                'sizes_available' => ['S', 'M', 'L', 'XL'],
                'colors_available' => ['Black', 'Gray', 'Yellow'],
                'in_stock' => true,
            ],

            // Pants
            [
                'name' => 'Arc\'teryx Beta AR Waterproof Pants',
                'description' => 'Premium waterproof pants with Gore-Tex Pro. 28000mm waterproof rating, reinforced knees and seat.',
                'price' => 279.99,
                'original_price' => 329.99,
                'url' => 'https://www.sportland.lt/product/arcteryx-beta-pants',
                'image_url' => 'https://placehold.co/600x400/6C757D/white?text=Arc\'teryx+Pants',
                'category' => 'Outdoor Pants',
                'product_type' => 'pants',
                'is_waterproof' => true,
                'waterproof_rating' => 10,
                'sizes_available' => ['M', 'L', 'XL'],
                'colors_available' => ['Black', 'Graphite'],
                'in_stock' => true,
            ],
            [
                'name' => 'Patagonia Torrentshell Pants',
                'description' => 'Waterproof rain pants with H2No Performance Standard shell. 10000mm waterproof.',
                'price' => 149.99,
                'original_price' => null,
                'url' => 'https://pigu.lt/product/patagonia-torrentshell-pants',
                'image_url' => 'https://placehold.co/600x400/FFC107/white?text=Patagonia+Pants',
                'category' => 'Rain Pants',
                'product_type' => 'pants',
                'is_waterproof' => true,
                'waterproof_rating' => 8,
                'sizes_available' => ['S', 'M', 'L', 'XL'],
                'colors_available' => ['Black', 'Navy'],
                'in_stock' => true,
            ],

            // Shoes
            [
                'name' => 'Salomon X Ultra 4 GTX Waterproof Hiking Shoes',
                'description' => 'Waterproof hiking shoes with Gore-Tex membrane. Advanced Chassis for stability, Contagrip sole.',
                'price' => 169.99,
                'original_price' => 189.99,
                'url' => 'https://www.220.lv/product/salomon-x-ultra-gtx',
                'image_url' => 'https://placehold.co/600x400/17A2B8/white?text=Salomon+Shoes',
                'category' => 'Hiking Shoes',
                'product_type' => 'shoes',
                'is_waterproof' => true,
                'waterproof_rating' => 9,
                'sizes_available' => ['40', '41', '42', '43', '44', '45'],
                'colors_available' => ['Black/Blue', 'Gray/Orange'],
                'in_stock' => true,
            ],
            [
                'name' => 'Merrell Moab 2 Waterproof Boots',
                'description' => 'Waterproof hiking boots with M Select DRY technology. Durable leather and mesh upper.',
                'price' => 139.99,
                'original_price' => null,
                'url' => 'https://www.decathlon.lt/product/merrell-moab-2-waterproof',
                'image_url' => 'https://placehold.co/600x400/6F42C1/white?text=Merrell+Boots',
                'category' => 'Hiking Boots',
                'product_type' => 'shoes',
                'is_waterproof' => true,
                'waterproof_rating' => 8,
                'sizes_available' => ['41', '42', '43', '44', '45'],
                'colors_available' => ['Brown', 'Black'],
                'in_stock' => true,
            ],
            [
                'name' => 'Timberland PRO Waterproof Work Boots',
                'description' => 'Waterproof work boots with TimberDry membrane. Steel toe, anti-fatigue technology.',
                'price' => 199.99,
                'original_price' => 249.99,
                'url' => 'https://www.varle.lt/product/timberland-pro-boots',
                'image_url' => 'https://placehold.co/600x400/E83E8C/white?text=Timberland+Boots',
                'category' => 'Work Boots',
                'product_type' => 'shoes',
                'is_waterproof' => true,
                'waterproof_rating' => 9,
                'sizes_available' => ['40', '41', '42', '43', '44'],
                'colors_available' => ['Wheat', 'Black'],
                'in_stock' => true,
            ],

            // Accessories
            [
                'name' => 'Outdoor Research Waterproof Gloves',
                'description' => 'Waterproof insulated gloves with Gore-Tex insert. Perfect for winter activities.',
                'price' => 79.99,
                'original_price' => null,
                'url' => 'https://pigu.lt/product/or-waterproof-gloves',
                'image_url' => 'https://placehold.co/600x400/20C997/white?text=OR+Gloves',
                'category' => 'Gloves',
                'product_type' => 'accessories',
                'is_waterproof' => true,
                'waterproof_rating' => 9,
                'sizes_available' => ['S', 'M', 'L', 'XL'],
                'colors_available' => ['Black', 'Gray'],
                'in_stock' => true,
            ],
            [
                'name' => 'Sea to Summit Waterproof Backpack Cover',
                'description' => 'Waterproof backpack cover. Protects your gear from rain. 70L capacity.',
                'price' => 29.99,
                'original_price' => 34.99,
                'url' => 'https://www.sportland.lt/product/s2s-backpack-cover',
                'image_url' => 'https://placehold.co/600x400/FD7E14/white?text=Backpack+Cover',
                'category' => 'Backpack Accessories',
                'product_type' => 'accessories',
                'is_waterproof' => true,
                'waterproof_rating' => 10,
                'sizes_available' => ['One Size'],
                'colors_available' => ['Yellow', 'Orange', 'Blue'],
                'in_stock' => true,
            ],
        ];

        foreach ($products as $productData) {
            // Randomly assign to a store
            $store = $stores->random();

            Product::create(array_merge($productData, [
                'store_id' => $store->id,
                'external_id' => 'SAMPLE-' . uniqid(),
                'currency' => 'EUR',
                'scraped_at' => Carbon::now(),
            ]));
        }

        $this->command->info('Sample products seeded successfully!');
        $this->command->info('Total products: ' . count($products));
    }
}
