<?php

namespace Database\Seeders;

use App\Models\Gender;
use Illuminate\Database\Seeder;

class GenderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genders = [
            [
                'name' => 'Mens',
                'slug' => 'mens',
                'is_active' => true,
            ],
            [
                'name' => 'Womens',
                'slug' => 'womens',
                'is_active' => true,
            ],
            [
                'name' => 'Kids',
                'slug' => 'kids',
                'is_active' => true,
            ],
            [
                'name' => 'Unisex',
                'slug' => 'unisex',
                'is_active' => true,
            ],
        ];

        foreach ($genders as $genderData) {
            Gender::create($genderData);
        }

        $this->command->info('✓ Created ' . count($genders) . ' genders successfully!');
    }
}
