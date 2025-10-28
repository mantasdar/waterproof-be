<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ParentCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define parent categories and their children mapping
        $hierarchy = [
            'Clothing' => [
                'description' => 'Waterproof clothing and outerwear',
                'children' => ['Jackets', 'Coats', 'Pants', 'Overalls', 'Suits', 'Ponchos'],
            ],
            'Footwear' => [
                'description' => 'Waterproof footwear for all activities',
                'children' => ['Boots', 'Shoes', 'Sneakers', 'Hiking Boots', 'Trekking Boots', 'Rubber Boots', 'Outdoor Footwear', 'Winter Boots'],
            ],
            'Bags & Storage' => [
                'description' => 'Waterproof bags and storage solutions',
                'children' => ['Bags', 'Backpacks', 'Dry Bags', 'Storage Boxes', 'Cases', 'Containers', 'Pouches', 'Phone Cases', 'Phone Pouches', 'Camera Cases'],
            ],
            'Accessories' => [
                'description' => 'Waterproof accessories and personal items',
                'children' => ['Hats', 'Caps', 'Gloves', 'Socks', 'Gaiters', 'Shoe Covers', 'Belts'],
            ],
            'Covers & Protection' => [
                'description' => 'Waterproof covers and protective gear',
                'children' => ['Covers', 'Backpack Covers', 'Seat Covers', 'Bike Covers', 'Tents', 'Tarps'],
            ],
            'Specialized Gear' => [
                'description' => 'Sport-specific waterproof equipment',
                'children' => ['Safety Gear', 'Sportswear', 'Cycling Gear', 'Running Gear', 'Sailing Gear', 'Ski Shells'],
            ],
        ];

        $this->command->info('Creating parent categories and organizing hierarchy...');

        foreach ($hierarchy as $parentName => $config) {
            // Create or get parent category
            $parent = Category::firstOrCreate(
                ['slug' => Str::slug($parentName)],
                [
                    'name' => $parentName,
                    'slug' => Str::slug($parentName),
                    'description' => $config['description'],
                    'is_active' => true,
                    'parent_id' => null,
                ]
            );

            $this->command->info("Parent: {$parentName} (ID: {$parent->id})");

            // Update children to have this parent
            $updatedCount = 0;
            foreach ($config['children'] as $childName) {
                $child = Category::where('name', $childName)->first();

                if ($child && $child->parent_id === null) {
                    $child->update(['parent_id' => $parent->id]);
                    $updatedCount++;
                    $this->command->info("  └─ {$childName}");
                }
            }

            $this->command->info("  Updated {$updatedCount} children");
            $this->command->newLine();
        }

        // Summary
        $totalParents = Category::whereNull('parent_id')->count();
        $totalChildren = Category::whereNotNull('parent_id')->count();

        $this->command->info('✓ Category hierarchy created successfully!');
        $this->command->info("Total parent categories: {$totalParents}");
        $this->command->info("Total child categories: {$totalChildren}");
    }
}
