<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BranchSeeder extends Seeder
{
    /**
     * Seed the branches and the users assigned to them.
     */
    public function run(): void
    {
        DB::table('branches')->insert([
            ['id' => 1, 'name' => 'الفرع الرئيسى', 'status' => 1, 'created_at' => null, 'updated_at' => null, 'address' => null],
        ]);

        DB::table('branch_user')->insert([
            ['id' => 1, 'user_id' => 1, 'branch_id' => 1, 'created_at' => null, 'updated_at' => null],
            ['id' => 2, 'user_id' => 9, 'branch_id' => 1, 'created_at' => null, 'updated_at' => null],
            ['id' => 10, 'user_id' => 9, 'branch_id' => 1, 'created_at' => null, 'updated_at' => null],
        ]);
    }
}
