<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('box_id')
                ->constrained('boxes')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('folder_number');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['box_id', 'folder_number'], 'uq_folders_box_number');
            $table->unique(['id', 'box_id'], 'uq_folders_id_box');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE folders
            ADD CONSTRAINT chk_folder_number_range CHECK (folder_number BETWEEN 1 AND 10);

            ALTER TABLE folders
            ADD CONSTRAINT chk_folder_date_range CHECK (
                start_date IS NULL OR end_date IS NULL OR end_date >= start_date
            );
        SQL);

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('folder_id')
                ->nullable()
                ->after('box_id')
                ->constrained('folders')
                ->restrictOnDelete();
            $table->date('start_date')->nullable()->after('title');
            $table->date('end_date')->nullable()->after('start_date');
        });

        // Migrate existing rows safely if any exist in the database
        DB::unprepared(<<<'SQL'
            UPDATE documents
            SET start_date = document_date,
                end_date = document_date
            WHERE start_date IS NULL OR end_date IS NULL;

            INSERT INTO folders (box_id, folder_number, created_at, updated_at)
            SELECT DISTINCT
                box_id,
                LEAST(GREATEST(COALESCE(folder_number, 1), 1), 10) AS folder_number,
                NOW(),
                NOW()
            FROM documents
            WHERE box_id IS NOT NULL
            ON CONFLICT (box_id, folder_number) DO NOTHING;

            UPDATE documents d
            SET folder_id = f.id
            FROM folders f
            WHERE d.box_id IS NOT NULL
              AND f.box_id = d.box_id
              AND f.folder_number = LEAST(GREATEST(COALESCE(d.folder_number, 1), 1), 10);
        SQL);

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents
            ALTER COLUMN start_date SET NOT NULL,
            ALTER COLUMN end_date SET NOT NULL;

            ALTER TABLE documents
            DROP CONSTRAINT IF EXISTS chk_document_location_xor,
            DROP CONSTRAINT IF EXISTS chk_document_folder_number;

            DROP INDEX IF EXISTS idx_documents_filter_exact;
        SQL);

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['document_date', 'folder_number']);

            $table->foreign(['folder_id', 'box_id'], 'fk_documents_folder_box')
                ->references(['id', 'box_id'])
                ->on('folders')
                ->restrictOnDelete();

            $table->index(['start_date', 'end_date', 'office_id', 'document_type_id'], 'idx_documents_filter_dates');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents
            ADD CONSTRAINT chk_document_location_xor CHECK (
                (box_id IS NOT NULL AND folder_id IS NOT NULL AND shelf_level_id IS NULL)
                OR
                (box_id IS NULL AND folder_id IS NULL AND shelf_level_id IS NOT NULL)
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_date_range CHECK (end_date >= start_date);

            CREATE INDEX idx_documents_folder_id
            ON documents (folder_id)
            WHERE folder_id IS NOT NULL;
        SQL);

        Schema::table('relocation_logs', function (Blueprint $table) {
            $table->foreignId('from_folder_id')
                ->nullable()
                ->after('from_box_id')
                ->constrained('folders')
                ->restrictOnDelete();
            $table->foreignId('to_folder_id')
                ->nullable()
                ->after('to_box_id')
                ->constrained('folders')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('relocation_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_folder_id');
            $table->dropConstrainedForeignId('to_folder_id');
        });

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS idx_documents_folder_id;
            ALTER TABLE documents
            DROP CONSTRAINT IF EXISTS chk_document_location_xor,
            DROP CONSTRAINT IF EXISTS chk_document_date_range,
            DROP CONSTRAINT IF EXISTS fk_documents_folder_box;
        SQL);

        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('idx_documents_filter_dates');
            $table->date('document_date')->nullable()->after('title');
            $table->unsignedSmallInteger('folder_number')->nullable()->after('shelf_level_id');
        });

        DB::unprepared(<<<'SQL'
            UPDATE documents d
            SET document_date = d.start_date,
                folder_number = f.folder_number
            FROM folders f
            WHERE d.folder_id = f.id;

            UPDATE documents
            SET document_date = start_date
            WHERE document_date IS NULL;

            ALTER TABLE documents
            ALTER COLUMN document_date SET NOT NULL;
        SQL);

        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
            $table->dropColumn(['start_date', 'end_date']);
            $table->index(['document_date', 'office_id', 'document_type_id'], 'idx_documents_filter_exact');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents
            ADD CONSTRAINT chk_document_location_xor CHECK (
                (box_id IS NOT NULL AND shelf_level_id IS NULL)
                OR
                (box_id IS NULL AND shelf_level_id IS NOT NULL)
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_folder_number CHECK (
                folder_number IS NULL OR folder_number >= 1
            );
        SQL);

        Schema::dropIfExists('folders');
    }
};
