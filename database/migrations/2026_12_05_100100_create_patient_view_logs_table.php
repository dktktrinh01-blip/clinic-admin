<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nhật ký xem dữ liệu bệnh nhân (ADR-002): mỗi lần mở dữ liệu từ kết nối `portal` → 1 dòng (ai, lúc nào, IP, xem gì, bộ lọc).
 * CHỈ THÊM: trigger chặn UPDATE/DELETE ở mức DB (UI không có nút sửa/xoá; model cũng chặn).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_view_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_email')->nullable();       // giữ lại khi user bị xoá
            $table->string('source', 100);                  // vd. portal.lich_hen
            $table->string('action', 50)->default('xem');
            $table->jsonb('filters')->nullable();           // bộ lọc đã dùng (vd. {"ngay":"2026-12-05"})
            $table->unsignedInteger('row_count')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampTz('created_at')->useCurrent()->index();
            $table->index(['user_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION patient_view_logs_append_only() RETURNS trigger
                LANGUAGE plpgsql AS $f$
            BEGIN
                RAISE EXCEPTION 'patient_view_logs chỉ được thêm, không sửa/xoá (ADR-002)';
            END
            $f$;
            CREATE TRIGGER patient_view_logs_no_update_delete
                BEFORE UPDATE OR DELETE ON patient_view_logs
                FOR EACH ROW EXECUTE FUNCTION patient_view_logs_append_only();
            CREATE TRIGGER patient_view_logs_no_truncate
                BEFORE TRUNCATE ON patient_view_logs
                FOR EACH STATEMENT EXECUTE FUNCTION patient_view_logs_append_only();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_view_logs');
        DB::unprepared('DROP FUNCTION IF EXISTS patient_view_logs_append_only()');
    }
};
