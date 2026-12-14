<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\BudgetWeek;
use App\Models\BudgetEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Demo Users (Dummy user & Secret123 admin)
        $dummyUser = User::firstOrCreate(
            ['email' => 'dummy@kitakita.test'],
            [
                'name' => 'Dummy User',
                'username' => 'dummy',
                'role' => 'user',
                'opening_cash' => 50000,
                'currency' => 'USD',
                'password' => Hash::make('password'),
            ]
        );

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@kitakita.test'],
            [
                'name' => 'Admin User',
                'username' => 'admin',
                'role' => 'admin',
                'opening_cash' => 100000,
                'currency' => 'USD',
                'password' => Hash::make('Secret123'),
            ]
        );

        // 2. Seed Categories
        $this->call([
            CategorySeeder::class,
        ]);

        // 3. Seed Transactions using mockData.json assigned to dummyUser
        $data = json_decode(
            file_get_contents(database_path('seeders/data/mockData.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $lookup = Category::all()->mapWithKeys(
            fn ($c) => [$c->type . '|' . $c->name => $c->id]
        );

        foreach ($data['transactions'] as $tx) {
            $key = $tx['type'] . '|' . $tx['cat'];

            Transaction::create([
                'user_id' => $dummyUser->id,
                'category_id' => $lookup[$key] ?? throw new RuntimeException("No category for {$key}"),
                'transaction_date' => $tx['date'],
                'description' => $tx['desc'] ?? null,
                'amount' => $tx['amt'],
            ]);
        }

        // Create a sample budget week and entries for dummyUser
        $budgetWeek = BudgetWeek::firstOrCreate(
            ['user_id' => $dummyUser->id, 'week_start' => '2026-11-01'],
            ['starting_cash' => 50000]
        );

        BudgetEntry::firstOrCreate(
            ['budget_week_id' => $budgetWeek->id, 'entry_date' => '2026-11-02'],
            [
                'type' => 'income',
                'description' => 'Weekly starter income',
                'amount' => 10000,
            ]
        );
    }
}
