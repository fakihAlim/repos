<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 20)->index();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by_id')->constrained('users')->restrictOnDelete();
            $table->text('title');
            $table->text('abstract_id')->nullable();
            $table->text('abstract_en')->nullable();
            $table->string('keywords', 500)->nullable();
            $table->unsignedSmallInteger('year')->index();
            $table->string('status', 30)->default('draft')->index();
            $table->json('advisors')->nullable();
            $table->json('authors_list')->nullable();
            $table->string('journal_name', 255)->nullable();
            $table->string('volume_issue', 120)->nullable();
            $table->string('doi_url', 255)->nullable();
            $table->foreignId('validated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['type', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
