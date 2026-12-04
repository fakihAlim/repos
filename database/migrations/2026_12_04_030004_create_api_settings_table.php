<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_settings', function (Blueprint $table) {
            $table->id();
            $table->string('campus_name', 160)->default('Universitas Nusantara');
            $table->string('mode', 20)->default('mock');
            $table->string('base_url', 255)->default('https://api.kampus.ac.id/v1');
            $table->text('bearer_token')->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(5);
            $table->text('ip_whitelist')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_settings');
    }
};
