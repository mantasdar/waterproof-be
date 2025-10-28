<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Outerwear
            [
                'name' => 'Jackets',
                'description' => 'Waterproof and weather-resistant jackets for outdoor activities',
            ],
            [
                'name' => 'Coats',
                'description' => 'Long waterproof coats and parkas',
            ],
            [
                'name' => 'Pants',
                'description' => 'Waterproof pants and trousers',
            ],
            [
                'name' => 'Overalls',
                'description' => 'Full-body waterproof overalls and bibs',
            ],
            [
                'name' => 'Suits',
                'description' => 'Waterproof suits and complete outfits',
            ],
            [
                'name' => 'Ponchos',
                'description' => 'Waterproof ponchos and rain capes',
            ],

            // Footwear
            [
                'name' => 'Boots',
                'description' => 'Waterproof boots for various activities',
            ],
            [
                'name' => 'Shoes',
                'description' => 'Waterproof shoes for everyday wear',
            ],
            [
                'name' => 'Sneakers',
                'description' => 'Waterproof sneakers and casual footwear',
            ],
            [
                'name' => 'Hiking Boots',
                'description' => 'Waterproof boots designed for hiking and trekking',
            ],
            [
                'name' => 'Trekking Boots',
                'description' => 'Durable waterproof boots for long-distance trekking',
            ],
            [
                'name' => 'Rubber Boots',
                'description' => 'Full rubber waterproof boots for wet conditions',
            ],
            [
                'name' => 'Outdoor Footwear',
                'description' => 'General waterproof outdoor footwear',
            ],
            [
                'name' => 'Winter Boots',
                'description' => 'Insulated waterproof boots for cold weather',
            ],

            // Bags & Storage
            [
                'name' => 'Bags',
                'description' => 'Waterproof bags for various purposes',
            ],
            [
                'name' => 'Backpacks',
                'description' => 'Waterproof backpacks and rucksacks',
            ],
            [
                'name' => 'Dry Bags',
                'description' => 'Specialized waterproof dry bags for water sports',
            ],
            [
                'name' => 'Storage Boxes',
                'description' => 'Waterproof storage boxes and containers',
            ],
            [
                'name' => 'Cases',
                'description' => 'Waterproof cases for equipment protection',
            ],
            [
                'name' => 'Containers',
                'description' => 'Waterproof containers for storage',
            ],
            [
                'name' => 'Pouches',
                'description' => 'Small waterproof pouches for valuables',
            ],
            [
                'name' => 'Phone Cases',
                'description' => 'Waterproof cases for mobile phones',
            ],
            [
                'name' => 'Phone Pouches',
                'description' => 'Waterproof pouches for phones and small electronics',
            ],
            [
                'name' => 'Camera Cases',
                'description' => 'Waterproof cases for cameras and photography equipment',
            ],

            // Accessories
            [
                'name' => 'Hats',
                'description' => 'Waterproof hats and headwear',
            ],
            [
                'name' => 'Caps',
                'description' => 'Waterproof caps and baseball hats',
            ],
            [
                'name' => 'Gloves',
                'description' => 'Waterproof gloves for hands protection',
            ],
            [
                'name' => 'Socks',
                'description' => 'Waterproof socks for wet conditions',
            ],
            [
                'name' => 'Gaiters',
                'description' => 'Waterproof gaiters for leg and boot protection',
            ],
            [
                'name' => 'Shoe Covers',
                'description' => 'Waterproof covers to protect shoes',
            ],
            [
                'name' => 'Belts',
                'description' => 'Waterproof belts and waist accessories',
            ],

            // Covers & Protection
            [
                'name' => 'Covers',
                'description' => 'General waterproof covers for various items',
            ],
            [
                'name' => 'Backpack Covers',
                'description' => 'Waterproof rain covers for backpacks',
            ],
            [
                'name' => 'Seat Covers',
                'description' => 'Waterproof covers for seats and furniture',
            ],
            [
                'name' => 'Bike Covers',
                'description' => 'Waterproof covers for bicycles and motorcycles',
            ],
            [
                'name' => 'Tents',
                'description' => 'Waterproof tents for camping',
            ],
            [
                'name' => 'Tarps',
                'description' => 'Waterproof tarpaulins and ground sheets',
            ],

            // Specialized Gear
            [
                'name' => 'Safety Gear',
                'description' => 'Waterproof safety equipment and protective gear',
            ],
            [
                'name' => 'Sportswear',
                'description' => 'Waterproof sportswear and athletic clothing',
            ],
            [
                'name' => 'Cycling Gear',
                'description' => 'Waterproof cycling clothing and accessories',
            ],
            [
                'name' => 'Running Gear',
                'description' => 'Waterproof running apparel',
            ],
            [
                'name' => 'Sailing Gear',
                'description' => 'Waterproof sailing and marine clothing',
            ],
            [
                'name' => 'Ski Shells',
                'description' => 'Waterproof ski jackets and snow sports shells',
            ],
        ];

        foreach ($categories as $categoryData) {
            // Explicitly generate slug
            $categoryData['slug'] = Str::slug($categoryData['name']);
            Category::create($categoryData);
        }

        $this->command->info('Created ' . count($categories) . ' categories successfully!');
    }
}
