<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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
                'password' => Hash::make('123'),
                'username' => 'bayan',
                'status' => 1,
                'deleted_at' => null,
                'remember_token' => null,
                'created_at' => '2025-09-29 09:27:19',
                'updated_at' => '2025-09-29 09:27:19',
                'representative_id' => null,
            ],
            [
                'id' => 2,
                'name' => 'admin',
                'password' => Hash::make('29652'),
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
