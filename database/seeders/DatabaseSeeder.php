<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The original dump was imported with this session time zone; using the same one
        // guarantees the TIMESTAMP columns store exactly the same values.
        DB::statement("SET time_zone = '+00:00'");

        $this->call([
            UserSeeder::class,
            BranchSeeder::class,
            RolesAndPermissionsSeeder::class,
            CategorySeeder::class,
            UnitSeeder::class,
            StockSeeder::class,
            SettingTableSeeder::class,
           // SafeSeeder::class,
            CurrencySeeder::class,
            ProductSeeder::class,
            ProductsSeeder::class,
            AccountTreeSeeder::class,
            PermissionTableSeeder::class,
        ]);
    }
}
