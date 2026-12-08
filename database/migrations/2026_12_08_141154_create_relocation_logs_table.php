<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('relocation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->nullable()
                ->constrained('documents')
                ->restrictOnDelete();
            $table->foreignId('box_id')
                ->nullable()
                ->constrained('boxes')
                ->restrictOnDelete();
            $table->foreignId('from_shelf_level_id')
                ->constrained('shelf_levels')
                ->restrictOnDelete();
            $table->foreignId('from_box_id')
                ->nullable()
                ->constrained('boxes')
                ->restrictOnDelete();
            $table->foreignId('to_shelf_level_id')
                ->constrained('shelf_levels')
                ->restrictOnDelete();
            $table->foreignId('to_box_id')
                ->nullable()
                ->constrained('boxes')
                ->restrictOnDelete();
            $table->text('reason');
            $table->foreignId('moved_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('moved_at');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE relocation_logs
            ADD CONSTRAINT chk_relocation_target_xor CHECK (
                (document_id IS NOT NULL AND box_id IS NULL)
                OR
                (document_id IS NULL AND box_id IS NOT NULL)
            );

            CREATE INDEX idx_reloc_doc_date
            ON relocation_logs (document_id, moved_at DESC)
            WHERE document_id IS NOT NULL;

            CREATE INDEX idx_reloc_box_date
            ON relocation_logs (box_id, moved_at DESC)
            WHERE box_id IS NOT NULL;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relocation_logs');
    }
};
