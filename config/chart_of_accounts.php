<?php

return [
    'page_size' => 50,

    'levels' => [
        1 => [
            'label' => 'المستوى الأول',
            'badge' => 'primary',
            'table' => 'tree1s',
            'name_column' => 'tree1_name',
            'code_column' => 'tree1_code',
        ],
        2 => [
            'label' => 'المستوى الثاني',
            'badge' => 'success',
            'table' => 'tree2s',
            'name_column' => 'tree2_name',
            'code_column' => 'tree2_code',
        ],
        3 => [
            'label' => 'المستوى الثالث',
            'badge' => 'warning',
            'table' => 'tree3s',
            'name_column' => 'tree3_name',
            'code_column' => 'tree3_code',
        ],
        4 => [
            'label' => 'المستوى الرابع',
            'badge' => 'info',
            'table' => 'tree4s',
            'name_column' => 'tree4_name',
            'code_column' => 'tree4_code',
        ],
    ],

    'multipliers' => [
        2 => 10,
        3 => 100,
        4 => 100000,
    ],

    'sibling_limits' => [
        2 => 9,
        3 => 99,
        4 => 99999,
    ],

    'locked_groups' => [1202, 1203, 1205, 1206, 2301],
    'locked_group_note' => 'تدار من صفحتها الخاصة',
    'locked_accounts' => [410100001, 510100001, 420100001, 520100001],
    'locked_account_note' => 'حساب محمي',

    'root_limit' => 9,

    'contact_groups' => [
        1205 => 'customers',
        2301 => 'suppliers',
        1206 => 'representatives',
    ],

    'messages' => [
        'full' => 'هذه المجموعة ممتلئة، لا يمكن إضافة المزيد في هذا المستوى',
        'root_limit' => 'لا يمكن إضافة أكثر من 9 حسابات رئيسية',
        'root_delete_protected' => 'حساب رئيسي أساسي لا يمكن حذفه',
        'locked_group' => 'هذه المجموعة تدار من صفحتها الخاصة ولا يمكن تعديلها من هنا',
        'locked_account' => 'هذا الحساب محمي ولا يمكن تعديله أو حذفه',
        'has_children' => 'لا يمكن حذف الحساب لاحتوائه على حسابات فرعية',
        'has_restrictions' => 'لا يمكن حذف الحساب لوجود قيود محاسبية مرتبطة به',
        'customer_linked' => 'لا يمكن حذف الحساب لارتباطه بعميل',
        'invalid_level' => 'المستوى غير صحيح',
        'parent_not_found' => 'الحساب الأب غير موجود',
        'name_required' => 'اسم الحساب مطلوب',
        'name_max' => 'اسم الحساب يجب ألا يزيد عن 255 حرفاً',
        'name_unique' => 'اسم الحساب مستخدم بالفعل في هذا المستوى',
        'created' => 'تم حفظ الحساب بنجاح',
        'updated' => 'تم تحديث الحساب بنجاح',
        'deleted' => 'تم حذف الحساب بنجاح',
        'status_updated' => 'تم تحديث حالة الحساب بنجاح',
    ],
];
