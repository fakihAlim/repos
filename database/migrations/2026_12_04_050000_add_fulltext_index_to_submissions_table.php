<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE INDEX IF NOT EXISTS submissions_fulltext_idx ON submissions USING GIN (to_tsvector('simple', coalesce(title, '') || ' ' || coalesce(keywords, '') || ' ' || coalesce(abstract_id, '') || ' ' || coalesce(abstract_en, '')))"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS submissions_fulltext_idx');
        }
    }
};
