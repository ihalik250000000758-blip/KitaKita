<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Order matters: parent table first, then child table
        $this->call([
            CategorySeeder::class,
            TransactionSeeder::class,
        ]);
    }
}