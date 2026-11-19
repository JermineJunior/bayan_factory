<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('categories')->insert([
            [
                'id' => 1,
                'name' => 'خام',
                'status' => 1,
                'created_at' => '2025-12-06 08:11:24',
                'updated_at' => '2025-12-19 13:54:46',
                'order' => 0,
                'main_category_id' => null,
            ],
            [
                'id' => 2,
                'name' => 'منتج نهائى',
                'status' => 1,
                'created_at' => '2025-12-06 08:11:58',
                'updated_at' => '2025-12-06 08:11:58',
                'order' => 0,
                'main_category_id' => null,
            ],
        ]);
    }
}
