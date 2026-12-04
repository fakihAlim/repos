<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim_nidn', 32)->nullable()->unique()->after('id');
            $table->string('user_type', 20)->default('mahasiswa')->after('email');
            $table->string('prodi', 120)->nullable()->after('user_type');
            $table->string('fakultas', 120)->nullable()->after('prodi');
            $table->unsignedSmallInteger('angkatan')->nullable()->after('fakultas');
            $table->boolean('is_active')->default(true)->after('angkatan');
            $table->timestamp('api_synced_at')->nullable()->after('is_active');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nim_nidn']);
            $table->dropColumn([
                'nim_nidn',
                'user_type',
                'prodi',
                'fakultas',
                'angkatan',
                'is_active',
                'api_synced_at',
            ]);
        });
    }
};
