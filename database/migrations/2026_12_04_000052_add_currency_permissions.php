<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'قائمة العملات',
        'اضافة عملة',
        'تعديل عملة',
        'قائمة اسعار الصرف',
        'اضافة سعر صرف',
        'تعديل سعر صرف',
        'حذف سعر صرف',
        'تحديث اسعار المنتجات',
    ];

    private const REMOVED_PERMISSION = 'سعر الدولار اليوم';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(self::PERMISSIONS)
            ->map(fn (string $name) => Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]))
            ->all();

        $owner = Role::where('name', 'owner')->where('guard_name', 'web')->first();

        if ($owner) {
            $owner->givePermissionTo($permissions);
        }

        $removedPermission = Permission::where('name', self::REMOVED_PERMISSION)
            ->where('guard_name', 'web')
            ->first();

        if ($removedPermission) {
            $removedPermission->roles()->detach();
            $removedPermission->users()->detach();
            $removedPermission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::where('guard_name', 'web')
            ->whereIn('name', self::PERMISSIONS)
            ->get()
            ->each(function (Permission $permission) {
                $permission->roles()->detach();
                $permission->users()->detach();
                $permission->delete();
            });

        $permission = Permission::firstOrCreate([
            'name' => self::REMOVED_PERMISSION,
            'guard_name' => 'web',
        ]);

        $owner = Role::where('name', 'owner')->where('guard_name', 'web')->first();

        if ($owner) {
            $owner->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
