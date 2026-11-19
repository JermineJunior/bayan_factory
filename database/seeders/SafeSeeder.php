<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SafeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('safes')->insert([
            ['id' => 6, 'name' => 'الخزنة الرئيسية', 'status' => 1, 'created_at' => '2026-11-18 11:50:00', 'updated_at' => '2026-11-18 11:50:00'],
        ]);
    }
}
