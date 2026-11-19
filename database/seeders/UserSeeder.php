<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Seed the users (passwords are the original bcrypt hashes).
     */
    public function run(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'مهند عبد الوهاب',
                'password' => '$2y$12$KM7iYsM/xjjFCXZgPYdryu45EbCUierFC2cJul4rySgOEs4WBpG/S',
                'username' => 'bayan',
                'status' => 1,
                'deleted_at' => null,
                'remember_token' => 'xSw5Jk4Zflx0r4I8U3nZfFPYGrSyo84MhiiAfHgjHGvwEX4TV1rfyJlAPwmA',
                'created_at' => '2025-09-29 09:27:19',
                'updated_at' => '2025-09-29 09:27:19',
                'representative_id' => null,
            ],
            [
                'id' => 9,
                'name' => 'admin',
                'password' => '$2y$12$36znAI35OwbhFTTMTjS5MecDakjKwdCNhodBhRovOfZY1FVgrKzb6',
                'username' => 'admin',
                'status' => 1,
                'deleted_at' => null,
                'remember_token' => null,
                'created_at' => '2026-11-18 11:41:44',
                'updated_at' => '2026-11-18 11:41:44',
                'representative_id' => null,
            ],
        ]);
    }
}
