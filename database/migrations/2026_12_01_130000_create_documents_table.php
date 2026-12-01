<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Giấy tờ & hạn (pha 1, mục 3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 40)->index();               // App\Enums\DocumentType
            $table->string('issuer')->nullable();               // cơ quan cấp
            $table->string('number', 100)->nullable();          // số giấy tờ
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable()->index();    // trống = không hết hạn
            $table->json('remind_days');                        // mốc nhắc, mặc định [90, 30, 7]
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete(); // người phụ trách
            $table->string('scan_path')->nullable();            // disk "scans"
            $table->text('notes')->nullable();
            $table->string('topic', 100)->default('clinic-admin/legal-and-compliance')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
