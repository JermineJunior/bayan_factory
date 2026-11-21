<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const MEDICAL_PERMISSIONS = [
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

    private const MEDICAL_PERMISSION_IDS = [
        160 => 'اضافة خدمة',
        161 => 'تعديل خدمة',
        162 => 'حذف خدمة',
        163 => 'قائمة الخدمات الطبية',
        164 => 'اضافة فحص',
        165 => 'تعديل فحص',
        166 => 'حذف فحص',
        167 => 'قائمة فحوصات المعمل',
        168 => 'تفاصيل فحص',
    ];

    private const PRODUCTION_PERMISSIONS = [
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

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deletePermissions(self::MEDICAL_PERMISSIONS);

        if ((int) Permission::max('id') < 168 && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE permissions AUTO_INCREMENT = 169');
        }

        $permissions = collect(self::PRODUCTION_PERMISSIONS)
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

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->deletePermissions(self::PRODUCTION_PERMISSIONS);

        foreach (self::MEDICAL_PERMISSION_IDS as $id => $name) {
            if (Permission::where('name', $name)->where('guard_name', 'web')->exists() || Permission::whereKey($id)->exists()) {
                continue;
            }

            $permission = new Permission(['name' => $name, 'guard_name' => 'web']);
            $permission->id = $id;
            $permission->save();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function deletePermissions(array $names): void
    {
        Permission::where('guard_name', 'web')
            ->whereIn('name', $names)
            ->get()
            ->each(function (Permission $permission) {
                $permission->roles()->detach();
                $permission->users()->detach();
                $permission->delete();
            });
    }
};
