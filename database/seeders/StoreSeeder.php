<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = config('scraper.stores', []);

        foreach ($stores as $storeData) {
            Store::updateOrCreate(
                ['code' => $storeData['code']],
                $storeData
            );
        }

        $this->command->info('Stores seeded successfully!');
        $this->command->info('Total stores: ' . count($stores));
    }
}
