<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        // Always link to a REAL category id (falls back to creating one)
        $category = Category::query()->inRandomOrder()->first() ?? Category::factory()->create();

        $isSale = $category->type === 'sale';

        return [
            'category_id' => $category->id,
            'transaction_date' => fake()->dateTimeBetween('2026-11-01', '2026-11-30')->format('Y-m-d'),
            'description' => fake()->randomElement($isSale
                ? ['Retail counter sales', 'Website orders', 'Coffee bags wholesale', 'Workshop fee']
                : ['Green coffee beans', 'Packaging supplies', 'Social media ads', 'Electricity and water']),
            'amount' => $isSale
                ? fake()->randomFloat(2, 5000, 30000)
                : fake()->randomFloat(2, 1000, 25000),
        ];
    }
}