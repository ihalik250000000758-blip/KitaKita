<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Database\Seeder;
use RuntimeException;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(
            file_get_contents(database_path('seeders/data/mockData.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Lookup: "type|name" => category id  (e.g. "expense|Rent" => 6)
        $lookup = Category::all()->mapWithKeys(
            fn ($c) => [$c->type . '|' . $c->name => $c->id]
        );

        // 1) Starter data: the 42 demo transactions from mockData.json (in date order)
        foreach ($data['transactions'] as $tx) {
            $key = $tx['type'] . '|' . $tx['cat'];

            Transaction::create([
                'category_id' => $lookup[$key] ?? throw new RuntimeException("No category for {$key}"),
                'transaction_date' => $tx['date'],
                'description' => $tx['desc'],
                'amount' => $tx['amt'],
            ]);
        }

        // 2) Bulk test data from the factory (Nov 2026, always valid category ids)
        //    Remove this line if you want exactly the 42 demo rows.
        Transaction::factory()->count(8)->create();
    }
}