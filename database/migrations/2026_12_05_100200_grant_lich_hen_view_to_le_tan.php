<?php

use App\Support\Roles;
use App\Support\RoleSync;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Quyền mới `lich_hen.view` (trang Lịch hẹn đọc từ portal, ADR-002) – bật sẵn cho Lễ tân; vai trò khác Chủ tick thêm. */
return new class extends Migration
{
    public function up(): void
    {
        RoleSync::sync();
        Role::findByName(Roles::LE_TAN, 'web')->givePermissionTo(Roles::LE_TAN_DEFAULT);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        //
    }
};
