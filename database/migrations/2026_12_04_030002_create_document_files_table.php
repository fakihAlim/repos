<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->string('section_type', 40);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('storage_disk', 30)->default('private');
            $table->string('stored_path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('access_level', 30)->default('authenticated')->index();
            $table->date('embargo_until')->nullable()->index();
            $table->string('review_status', 30)->default('pending');
            $table->text('revision_note')->nullable();
            $table->unsignedInteger('page_count')->default(0);
            $table->string('render_status', 30)->default('pending');
            $table->timestamps();

            $table->unique(['submission_id', 'section_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_files');
    }
};
