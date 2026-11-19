<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('currencies')->insert([
            ['id' => 1, 'price_usd' => 74.00, 'user_id' => 2, 'created_at' => '2025-12-08 17:52:23', 'updated_at' => '2025-12-08 17:52:23'],
        ]);
    }
}
