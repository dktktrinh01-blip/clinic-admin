<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Người nhận tin Google Chat (pha 1, mục 5): nhân viên ↔ email Google cá nhân; nhóm ↔ space. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipient_groups', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();               // le-tan | bac-si | phu-ta …
            $table->string('name');
            $table->string('chat_space', 100)->nullable();      // vd. spaces/AAAA…
            $table->timestamps();
        });

        Schema::create('recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('chat_email')->unique();             // email Google cá nhân dùng Google Chat
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('recipient_group_recipient', function (Blueprint $table) {
            $table->foreignId('recipient_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            $table->primary(['recipient_group_id', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipient_group_recipient');
        Schema::dropIfExists('recipients');
        Schema::dropIfExists('recipient_groups');
    }
};
