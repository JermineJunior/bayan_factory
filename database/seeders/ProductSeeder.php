<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Seed the products with their units and opening stock.
     */
    public function run(): void
    {
        DB::table('products')->insert([
            [
                'id' => 70,
                'barcode' => '1',
                'name' => 'المنتح١',
                'name_en' => null,
                'category_id' => 2,
                'group_test_id' => null,
                'reorder_level' => 10,
                'unit_reorder_level' => 1,
                'expire_date' => null,
                'status' => 1,
                'created_at' => '2026-11-18 18:52:19',
                'updated_at' => '2026-11-18 18:52:19',
            ],
        ]);

        DB::table('product_units')->insert([
            [
                'id' => 255,
                'product_id' => 70,
                'unit_id' => 1,
                'price' => 1480000.00,
                'price_purchase' => 740000.00,
                'conversion_factor' => 1,
                'created_at' => null,
                'updated_at' => null,
                'price_usd' => 20000.00,
                'price_purchase_usd' => 10000.00,
            ],
        ]);

        DB::table('product_stocks')->insert([
            ['id' => 1, 'product_id' => 70, 'stock_id' => 7, 'quantity' => 0, 'unit_stock' => 1, 'created_at' => null, 'updated_at' => null],
        ]);
    }
}
