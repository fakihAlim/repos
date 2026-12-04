<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->id();
            $table->string('banner_title', 200)->default('Perpustakaan Digital Kampus');
            $table->text('banner_subtitle')->nullable();
            $table->string('banner_image_path', 500)->nullable();
            $table->boolean('banner_enabled')->default(true);
            $table->string('search_placeholder', 200)->default('Cari judul, penulis, NIM, atau kata kunci');
            $table->json('top_menus')->nullable();
            $table->json('faq_items')->nullable();
            $table->string('footer_unit_name', 200)->default('UPT Perpustakaan Pusat');
            $table->text('footer_address')->nullable();
            $table->string('footer_phone', 80)->nullable();
            $table->string('footer_email', 120)->nullable();
            $table->string('footer_npp', 80)->nullable();
            $table->json('footer_links')->nullable();
            $table->string('footer_copyright', 255)->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculties');
        Schema::dropIfExists('portal_settings');
    }
};
