<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $medicalPermissions = [
            'اضافة خدمة',
            'تعديل خدمة',
            'حذف خدمة',
            'قائمة الخدمات الطبية',
            'اضافة فحص',
            'تعديل فحص',
            'حذف فحص',
            'قائمة فحوصات المعمل',
            'تفاصيل فحص',
        ];

        Permission::where('guard_name', 'web')
            ->whereIn('name', $medicalPermissions)
            ->get()
            ->each(function (Permission $permission) {
                $permission->roles()->detach();
                $permission->users()->detach();
                $permission->delete();
            });

        $permissionNames = [
            'ميزان المراجعة',
            'قائمة طلبيات الانتاج',
            'اضافة طلبية انتاج',
            'تعديل طلبية انتاج',
            'حذف طلبية انتاج',
            'اعتماد طلبية انتاج',
            'قائمة صرف الخام',
            'اضافة صرف خام',
            'تعديل صرف خام',
            'حذف صرف خام',
            'قائمة مصروفات الانتاج',
            'اضافة مصروف انتاج',
            'قائمة المواد الخام',
            'اضافة مادة خام',
            'تعديل مادة خام',
            'حذف مادة خام',
            'قائمة وصفات الانتاج',
            'اضافة وصفة انتاج',
            'تعديل وصفة انتاج',
            'حذف وصفة انتاج',
            'قائمة خدمات الانتاج',
            'اضافة خدمة انتاج',
            'تعديل خدمة انتاج',
            'حذف خدمة انتاج',
            'تقارير الانتاج',
            'تقرير تكلفة الانتاج',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $name) => Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]))
            ->all();

        $owner = Role::where('name', 'owner')->where('guard_name', 'web')->first();

        if ($owner) {
            $owner->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
