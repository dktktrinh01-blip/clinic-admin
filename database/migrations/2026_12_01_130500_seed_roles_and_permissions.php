<?php

use App\Support\RoleSync;
use Illuminate\Database\Migrations\Migration;

/** Vai trò cố định của phòng khám + quyền module (dữ liệu khung, không phải dữ liệu nghiệp vụ). */
return new class extends Migration
{
    public function up(): void
    {
        RoleSync::sync();
    }

    public function down(): void
    {
        //
    }
};
