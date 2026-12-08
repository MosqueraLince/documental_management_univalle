<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared('CREATE EXTENSION IF NOT EXISTS unaccent;');
        DB::unprepared('CREATE EXTENSION IF NOT EXISTS pg_trgm;');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION immutable_unaccent(text)
            RETURNS text AS $$
                SELECT public.unaccent('public.unaccent', $1);
            $$ LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT;
        SQL);

        DB::unprepared('CREATE SEQUENCE IF NOT EXISTS doc_code_seq START 1;');
        DB::unprepared('CREATE SEQUENCE IF NOT EXISTS loan_code_seq START 1;');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP SEQUENCE IF EXISTS loan_code_seq;');
        DB::unprepared('DROP SEQUENCE IF EXISTS doc_code_seq;');
        DB::unprepared('DROP FUNCTION IF EXISTS immutable_unaccent(text);');
        DB::unprepared('DROP EXTENSION IF EXISTS pg_trgm;');
        DB::unprepared('DROP EXTENSION IF EXISTS unaccent;');
    }
};
