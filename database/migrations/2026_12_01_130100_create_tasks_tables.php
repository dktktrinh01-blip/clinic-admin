<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Việc + người nhận + nhật ký (pha 1, mục 4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('topic', 100)->default('clinic-admin/clinical-operations')->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('due_at')->nullable()->index();
            $table->string('kind', 20)->default('dot_xuat');    // dot_xuat | dinh_ky
            $table->string('recurrence', 20)->nullable();       // ngay | tuan | thang | quy | nam
            $table->string('urgency', 20)->default('thuong');   // thap | thuong | cao | khan
            $table->string('status', 20)->default('moi')->index(); // moi | da_xem | dang_lam | xong | huy
            $table->dateTime('snoozed_until')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('tasks')->nullOnDelete(); // lần trước của việc định kỳ
            $table->timestamps();
        });

        Schema::create('task_user', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['task_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('task_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30);                       // tao | ack | done | snooze | doi_trang_thai | nhac
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // người làm (app hoặc qua API by=)
            $table->string('via', 64)->default('app');          // app | api:<bên gọi> | he-thong
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_logs');
        Schema::dropIfExists('task_user');
        Schema::dropIfExists('tasks');
    }
};
