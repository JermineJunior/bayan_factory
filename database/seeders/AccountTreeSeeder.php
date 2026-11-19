<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountTreeSeeder extends Seeder
{
    /**
     * Seed the chart of accounts (levels 1 to 4).
     */
    public function run(): void
    {
        DB::table('tree1s')->insert([
            ['id' => 1, 'tree1_name' => 'الاصول', 'tree1_code' => 1, 'created_at' => '2025-09-29 09:27:20', 'updated_at' => '2025-09-29 09:27:20'],
            ['id' => 2, 'tree1_name' => 'الخصوم', 'tree1_code' => 2, 'created_at' => '2025-09-29 09:27:20', 'updated_at' => '2025-09-29 09:27:20'],
            ['id' => 3, 'tree1_name' => 'حقوق الملكية', 'tree1_code' => 3, 'created_at' => '2025-09-29 09:27:20', 'updated_at' => '2025-09-29 09:27:20'],
            ['id' => 4, 'tree1_name' => 'ايرادات', 'tree1_code' => 4, 'created_at' => '2025-09-29 09:27:20', 'updated_at' => '2025-09-29 09:27:20'],
            ['id' => 5, 'tree1_name' => 'منصرفات', 'tree1_code' => 5, 'created_at' => '2025-09-29 09:27:20', 'updated_at' => '2025-09-29 09:27:20'],
        ]);

        DB::table('tree2s')->insert([
            [
                'id' => 1,
                'tree2_name' => 'اصول ثابتة',
                'tree2_code' => 11,
                'tree1_id' => 1,
                'tree1_code' => 1,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 2,
                'tree2_name' => 'اصول متداولة',
                'tree2_code' => 12,
                'tree1_id' => 1,
                'tree1_code' => 1,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 3,
                'tree2_name' => 'مرتبات الموظفين',
                'tree2_code' => 21,
                'tree1_id' => 2,
                'tree1_code' => 2,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 4,
                'tree2_name' => 'دائنون حكوميون',
                'tree2_code' => 22,
                'tree1_id' => 2,
                'tree1_code' => 2,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 5,
                'tree2_name' => 'ايرادات اخرى ',
                'tree2_code' => 41,
                'tree1_id' => 4,
                'tree1_code' => 4,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 6,
                'tree2_name' => 'منصرفات اخرى',
                'tree2_code' => 51,
                'tree1_id' => 5,
                'tree1_code' => 5,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 7,
                'tree2_name' => 'المبيعات',
                'tree2_code' => 42,
                'tree1_id' => 4,
                'tree1_code' => 4,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 8,
                'tree2_name' => 'المشتريات',
                'tree2_code' => 52,
                'tree1_id' => 5,
                'tree1_code' => 5,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 9,
                'tree2_name' => 'الموردين',
                'tree2_code' => 23,
                'tree1_id' => 2,
                'tree1_code' => 2,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
        ]);

        DB::table('tree3s')->insert([
            [
                'id' => 1,
                'tree3_name' => 'الوكلاء',
                'tree3_code' => 1201,
                'tree2_id' => 2,
                'tree2_code' => 12,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 2,
                'tree3_name' => 'نقدية بالخزينة',
                'tree3_code' => 1202,
                'tree2_id' => 2,
                'tree2_code' => 12,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 3,
                'tree3_name' => 'نقدية بالبنوك',
                'tree3_code' => 1203,
                'tree2_id' => 2,
                'tree2_code' => 12,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 6,
                'tree3_name' => 'دائنون حكوميون',
                'tree3_code' => 2201,
                'tree2_id' => 4,
                'tree2_code' => 22,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 7,
                'tree3_name' => 'ايرادات اخري',
                'tree3_code' => 4101,
                'tree2_id' => 5,
                'tree2_code' => 41,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 8,
                'tree3_name' => 'منصرفات اخري',
                'tree3_code' => 5101,
                'tree2_id' => 6,
                'tree2_code' => 51,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 9,
                'tree3_name' => 'المبيعات',
                'tree3_code' => 4201,
                'tree2_id' => 7,
                'tree2_code' => 42,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 10,
                'tree3_name' => 'المشتريات',
                'tree3_code' => 5201,
                'tree2_id' => 8,
                'tree2_code' => 52,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 28,
                'tree3_name' => 'مرتجع مبيعات',
                'tree3_code' => 5901,
                'tree2_id' => 18,
                'tree2_code' => 59,
                'created_at' => '2026-01-28 08:29:55',
                'updated_at' => '2026-01-28 08:29:55',
            ],
        ]);

        DB::table('tree4s')->insert([
            [
                'id' => 2,
                'tree4_name' => 'منصرفات اليوم',
                'tree4_code' => 510100001,
                'tree3_id' => 8,
                'tree3_code' => 5101,
                'status' => 1,
                'user_id' => 1,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 3,
                'tree4_name' => 'المبيعات',
                'tree4_code' => 420100001,
                'tree3_id' => 9,
                'tree3_code' => 4201,
                'status' => 1,
                'user_id' => 1,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 4,
                'tree4_name' => 'المشتريات',
                'tree4_code' => 520100001,
                'tree3_id' => 10,
                'tree3_code' => 5201,
                'status' => 1,
                'user_id' => 1,
                'created_at' => '2025-09-29 09:27:20',
                'updated_at' => '2025-09-29 09:27:20',
            ],
            [
                'id' => 332,
                'tree4_name' => 'مرتجع مبيعات',
                'tree4_code' => 590100001,
                'tree3_id' => 28,
                'tree3_code' => 5901,
                'status' => 1,
                'user_id' => 7,
                'created_at' => '2026-01-28 08:30:28',
                'updated_at' => '2026-01-28 08:30:28',
            ],
            [
                'id' => 845,
                'tree4_name' => 'الخزنة الرئيسية',
                'tree4_code' => 590100005,
                'tree3_id' => 28,
                'tree3_code' => 5901,
                'status' => 1,
                'user_id' => 9,
                'created_at' => '2026-11-18 12:02:19',
                'updated_at' => '2026-11-18 12:02:19',
            ],
        ]);
    }
}
