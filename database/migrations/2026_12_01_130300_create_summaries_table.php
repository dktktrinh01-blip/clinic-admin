<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Số gộp do clinic-manager (vùng Đỏ) ĐẨY sang (DATA-ZONES luật 1). Chỉ số – không tên đầy đủ, không SĐT.
 * Một dòng = (nguồn, loại, kỳ, khoá) → metrics. Gửi lại cùng khoá = ghi đè (idempotent).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('summaries', function (Blueprint $table) {
            $table->id();
            $table->string('source', 64);                       // client của token, vd. clinic-manager
            $table->string('kind', 64);                         // vd. revenue_by_doctor
            $table->string('period', 10);                       // YYYY-MM | YYYY-MM-DD
            $table->string('key', 64);                          // mã gộp (vd. mã bác sĩ), [a-z0-9._-]
            $table->json('metrics');                            // {"revenue": 123, "visits": 4}
            $table->timestamps();
            $table->unique(['source', 'kind', 'period', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('summaries');
    }
};
