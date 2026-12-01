<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/categories.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Sale names first (ids 1-4), then expense names (ids 5-11, so "Rent" = id 6)
        foreach (['sale', 'expense'] as $type) {
            foreach ($data[$type] as $name) {
                Category::create(['name' => $name, 'type' => $type]);
            }
        }
    }
}