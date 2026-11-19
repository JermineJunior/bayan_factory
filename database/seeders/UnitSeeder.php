<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('units')->insert([
            ['id' => 1, 'name' => 'وحدة', 'status' => 1, 'created_at' => '2026-11-18 12:13:19', 'updated_at' => '2026-11-18 12:13:19'],
        ]);
    }
}
