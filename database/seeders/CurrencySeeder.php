<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Currency::updateOrCreate(
            ['code' => 'SDG'],
            [
                'name_en' => 'Sudanese Pound',
                'name_ar' => 'الجنيه السوداني',
                'symbol' => 'SDG',
                'decimals' => 2,
                'is_base' => true,
            ],
        );

        Currency::updateOrCreate(
            ['code' => 'USD'],
            [
                'name_en' => 'US Dollar',
                'name_ar' => 'الدولار الأمريكي',
                'symbol' => '$',
                'decimals' => 2,
                'is_base' => false,
            ],
        );
    }
}
