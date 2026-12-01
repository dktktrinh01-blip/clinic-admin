<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Tạo vai trò + quyền module theo App\Support\Roles (chạy trong migration; chạy lại không đổi quyền Chủ đã tick). */
final class RoleSync
{
    public static function sync(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(Roles::MODULE_PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (array_keys(Roles::LABELS) as $name) {
            $role = Role::findOrCreate($name, 'web');
            if ($name === Roles::THU_KY && $role->wasRecentlyCreated) {
                $role->syncPermissions(Roles::THU_KY_DEFAULT);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
