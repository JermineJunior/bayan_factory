<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class ProductsSeeder extends Seeder
{
    /**
     * Seed sample raw materials and finished products with their units and stock rows.
     */
    public function run(): void
    {
        $unit = Unit::firstOrCreate(['name' => 'وحدة'], ['status' => 1]);
        $stock = Stock::firstOrCreate(['name' => 'المخزن الرئيسي'], ['status' => 1]);

        $rawProducts = [
            ['name' => 'خشب MDF', 'barcode' => 'RM-001', 'price' => 850, 'price_purchase' => 800],
            ['name' => 'خشب زان', 'barcode' => 'RM-002', 'price' => 1200, 'price_purchase' => 1100],
            ['name' => 'حديد خام', 'barcode' => 'RM-003', 'price' => 450, 'price_purchase' => 420],
            ['name' => 'ألمنيوم', 'barcode' => 'RM-004', 'price' => 380, 'price_purchase' => 350],
            ['name' => 'دهان', 'barcode' => 'RM-005', 'price' => 180, 'price_purchase' => 165],
            ['name' => 'غراء', 'barcode' => 'RM-006', 'price' => 95, 'price_purchase' => 85],
            ['name' => 'مسامير', 'barcode' => 'RM-007', 'price' => 40, 'price_purchase' => 35],
            ['name' => 'مفصلات', 'barcode' => 'RM-008', 'price' => 60, 'price_purchase' => 52],
            ['name' => 'زجاج', 'barcode' => 'RM-009', 'price' => 320, 'price_purchase' => 300],
            ['name' => 'إسفنج', 'barcode' => 'RM-010', 'price' => 220, 'price_purchase' => 200],
        ];

        $finishedProducts = [
            ['name' => 'كرسي مكتب', 'barcode' => 'FG-001', 'price' => 2500, 'price_purchase' => 1800],
            ['name' => 'طاولة اجتماعات', 'barcode' => 'FG-002', 'price' => 7500, 'price_purchase' => 5200],
            ['name' => 'خزانة ملفات', 'barcode' => 'FG-003', 'price' => 4800, 'price_purchase' => 3400],
            ['name' => 'مكتب موظف', 'barcode' => 'FG-004', 'price' => 6200, 'price_purchase' => 4300],
            ['name' => 'سرير', 'barcode' => 'FG-005', 'price' => 9000, 'price_purchase' => 6500],
            ['name' => 'دولاب', 'barcode' => 'FG-006', 'price' => 7800, 'price_purchase' => 5600],
            ['name' => 'رف معدني', 'barcode' => 'FG-007', 'price' => 1500, 'price_purchase' => 1000],
        ];

        foreach ($rawProducts as $product) {
            $this->seedProduct($product, 1, $unit, $stock);
        }

        foreach ($finishedProducts as $product) {
            $this->seedProduct($product, 2, $unit, $stock);
        }
    }

    private function seedProduct(array $data, int $categoryId, Unit $unit, Stock $stock): void
    {
        $product = Product::updateOrCreate(
            ['name' => $data['name']],
            [
                'barcode' => $data['barcode'],
                'category_id' => $categoryId,
                'reorder_level' => 10,
                'unit_reorder_level' => 1,
                'status' => 1,
            ]
        );

        if (! $product->units()->wherePivot('unit_id', $unit->id)->exists()) {
            $product->units()->attach($unit->id, [
                'price' => $data['price'],
                'price_purchase' => $data['price_purchase'],
                'conversion_factor' => 1,
                'price_usd' => null,
                'price_purchase_usd' => null,
            ]);
        }

        if (! $product->stocks()->wherePivot('stock_id', $stock->id)->exists()) {
            $product->stocks()->attach($stock->id, [
                'quantity' => 0,
                'unit_stock' => $unit->id,
            ]);
        }
    }
}
