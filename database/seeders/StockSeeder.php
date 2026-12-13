<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('stocks')->insert([
            ['id' => 1, 'name' => 'المخزن الرئيسي', 'status' => 1, 'created_at' => '2026-11-18 12:12:39', 'updated_at' => '2026-11-18 12:12:39'],
        ]);
    }
}
