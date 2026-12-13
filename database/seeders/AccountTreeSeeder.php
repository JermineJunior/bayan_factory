<?php

namespace Database\Seeders;

use App\Models\Tree1;
use App\Models\Tree2;
use App\Models\Tree3;
use App\Models\Tree4;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountTreeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $accounts = $this->accounts();

            foreach ($accounts as $tree1Data) {

                // Level 1
                $tree1 = Tree1::updateOrCreate(
                    ['tree1_code' => $tree1Data['code']],
                    [
                        'tree1_name' => $tree1Data['name'],
                    ]
                );

                foreach ($tree1Data['children'] as $tree2Data) {

                    // Level 2
                    $tree2 = Tree2::updateOrCreate(
                        ['tree2_code' => $tree2Data['code']],
                        [
                            'tree2_name' => $tree2Data['name'],
                            'tree1_id' => $tree1->getKey(),
                            'tree1_code' => $tree1->tree1_code,
                        ]
                    );

                    foreach ($tree2Data['children'] as $tree3Data) {

                        // Level 3
                        $tree3 = Tree3::updateOrCreate(
                            ['tree3_code' => $tree3Data['code']],
                            [
                                'tree3_name' => $tree3Data['name'],
                                'tree2_id' => $tree2->getKey(),
                                'tree2_code' => $tree2->tree2_code,
                            ]
                        );

                        foreach ($tree3Data['children'] as $tree4Data) {

                            // Level 4
                            Tree4::updateOrCreate(
                                ['tree4_code' => $tree4Data['code']],
                                [
                                    'tree4_name' => $tree4Data['name'],
                                    'tree3_id' => $tree3->getKey(),
                                    'tree3_code' => $tree3->tree3_code,
                                    'user_id' => 1,
                                ]
                            );
                        }
                    }
                }
            }
        });
    }

    private function accounts(): array
    {
        return [

            // ==========================================
            // 1 - الاصول
            // ==========================================

            [
                'code' => 1,
                'name' => 'الاصول',
                'children' => [

                    [
                        'code' => 11,
                        'name' => 'اصول ثابتة',
                        'children' => [],
                    ],

                    [
                        'code' => 12,
                        'name' => 'اصول متداولة',
                        'children' => [

                            [
                                'code' => 1201,
                                'name' => 'الوكلاء',
                                'children' => [],
                            ],

                            [
                                'code' => 1202,
                                'name' => 'نقدية بالخزينة',
                                'children' => [],
                            ],

                            [
                                'code' => 1203,
                                'name' => 'نقدية بالبنوك',
                                'children' => [],
                            ],

                            [
                                'code' => 1204,
                                'name' => 'سلفيات الموظفين',
                                'children' => [],
                            ],

                            [
                                'code' => 1205,
                                'name' => 'المدينون العملاء',
                                'children' => [],
                            ],

                            [
                                'code' => 1206,
                                'name' => 'مدينون المناديب ',
                                'children' => [],
                            ],

                        ],
                    ],

                ],
            ],

            // ==========================================
            // 2 - الخصوم
            // ==========================================

            [
                'code' => 2,
                'name' => 'الخصوم',
                'children' => [

                    [
                        'code' => 21,
                        'name' => 'مرتبات الموظفين',
                        'children' => [

                            [
                                'code' => 2101,
                                'name' => 'الموظفين',
                                'children' => [],
                            ],

                        ],
                    ],

                    [
                        'code' => 22,
                        'name' => 'دائنون حكوميون',
                        'children' => [

                            [
                                'code' => 2201,
                                'name' => 'دائنون حكوميون',
                                'children' => [],
                            ],

                        ],
                    ],

                    [
                        'code' => 23,
                        'name' => 'الموردين',
                        'children' => [

                            [
                                'code' => 2301,
                                'name' => 'الموردين',
                                'children' => [],
                            ],

                        ],
                    ],

                ],
            ],

            // ==========================================
            // 3 - حقوق الملكية
            // ==========================================

            [
                'code' => 3,
                'name' => 'حقوق الملكية',
                'children' => [

                    [
                        'code' => 31,
                        'name' => 'راس المال',
                        'children' => [

                            [
                                'code' => 3101,
                                'name' => 'راس المال',
                                'children' => [

                                    [
                                        'code' => 310100001,
                                        'name' => 'راس المال',
                                    ],

                                ],
                            ],

                        ],
                    ],

                ],
            ],

            // ==========================================
            // 4 - ايرادات
            // ==========================================

            [
                'code' => 4,
                'name' => 'ايرادات',
                'children' => [

                    [
                        'code' => 41,
                        'name' => 'ايرادات اخرى ',
                        'children' => [

                            [
                                'code' => 4101,
                                'name' => 'ايرادات اخري',
                                'children' => [

                                    [
                                        'code' => 410100001,
                                        'name' => 'العمولات',
                                    ],

                                    [
                                        'code' => 410100002,
                                        'name' => 'إيرادات النقل',
                                    ],

                                ],
                            ],

                        ],
                    ],

                    [
                        'code' => 42,
                        'name' => 'المبيعات',
                        'children' => [

                            [
                                'code' => 4201,
                                'name' => 'المبيعات',
                                'children' => [

                                    [
                                        'code' => 420100001,
                                        'name' => 'المبيعات',
                                    ],

                                ],
                            ],

                        ],
                    ],

                ],
            ],

            // ==========================================
            // 5 - منصرفات
            // ==========================================

            [
                'code' => 5,
                'name' => 'منصرفات',
                'children' => [

                    [
                        'code' => 51,
                        'name' => 'منصرفات اخرى',
                        'children' => [

                            [
                                'code' => 5101,
                                'name' => 'منصرفات اخري',
                                'children' => [

                                    [
                                        'code' => 510100001,
                                        'name' => 'منصرفات اليوم',
                                    ],

                                ],
                            ],

                        ],
                    ],

                    [
                        'code' => 52,
                        'name' => 'المشتريات',
                        'children' => [

                            [
                                'code' => 5201,
                                'name' => 'المشتريات',
                                'children' => [

                                    [
                                        'code' => 520100001,
                                        'name' => 'المشتريات',
                                    ],

                                ],
                            ],

                        ],
                    ],

                    [
                        'code' => 53,
                        'name' => 'منصرفات مشتريات خارجية',
                        'children' => [

                            [
                                'code' => 5301,
                                'name' => 'منصرفات مشتريات خارجية',
                                'children' => [

                                    [
                                        'code' => 530100001,
                                        'name' => 'تامين',
                                    ],

                                    [
                                        'code' => 530100002,
                                        'name' => 'رسوم جمركية',
                                    ],

                                    [
                                        'code' => 530100003,
                                        'name' => 'تخليص جمركي',
                                    ],

                                    [
                                        'code' => 530100004,
                                        'name' => 'تفريغ ومناولة',
                                    ],

                                    [
                                        'code' => 530100005,
                                        'name' => 'نقل داخلي',
                                    ],

                                    [
                                        'code' => 530100006,
                                        'name' => 'عمولات بنكية',
                                    ],

                                    [
                                        'code' => 530100007,
                                        'name' => 'فروقات عملة',
                                    ],

                                    [
                                        'code' => 530100008,
                                        'name' => 'رسوم صيدلة',
                                    ],

                                ],
                            ],

                        ],
                    ],

                ],
            ],

        ];
    }
}
