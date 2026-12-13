<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::create(attributes: [
            'id' => 1,
            'name' => 'شركة بيان',
            'location' => 'الخرطوم',
            'logo' => 'bayan.jpg',
            'phone' => implode(',',['012999936','0923496595'])
        ]);
    }
}
