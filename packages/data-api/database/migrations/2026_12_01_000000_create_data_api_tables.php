<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_api_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('client', 64)->index();
            $table->char('token_hash', 64)->unique();
            $table->json('scopes');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('data_api_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')->nullable()->index();
            $table->string('client', 64);
            $table->string('method', 8);
            $table->string('path', 255);
            $table->unsignedSmallInteger('status');
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_api_logs');
        Schema::dropIfExists('data_api_tokens');
    }
};
