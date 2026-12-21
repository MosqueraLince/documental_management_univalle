<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('admin')->after('password');
            $table->jsonb('permissions')->default(DB::raw("'[]'::jsonb"))->after('role');
            $table->boolean('is_active')->default(true)->after('permissions');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE users
            ADD CONSTRAINT chk_users_role_enum CHECK (role IN ('admin', 'assistant'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS chk_users_role_enum;
        SQL);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'permissions', 'is_active']);
        });
    }
};
