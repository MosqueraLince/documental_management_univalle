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
        Schema::create('document_type_office', function (Blueprint $table) {
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->foreignId('office_id')
                ->constrained('offices')
                ->restrictOnDelete();
            $table->timestamps();

            $table->primary(['document_type_id', 'office_id']);
        });

        // Migrate any existing 1:N office assignments to the pivot table
        DB::unprepared(<<<'SQL'
            INSERT INTO document_type_office (document_type_id, office_id, created_at, updated_at)
            SELECT id, office_id, created_at, updated_at
            FROM document_types
            WHERE office_id IS NOT NULL
            ON CONFLICT DO NOTHING;
        SQL);

        // Point composite FKs on boxes and documents to document_type_office (RN-01)
        DB::unprepared(<<<'SQL'
            ALTER TABLE documents DROP CONSTRAINT IF EXISTS fk_documents_type_office;
            ALTER TABLE boxes DROP CONSTRAINT IF EXISTS fk_boxes_type_office;

            ALTER TABLE boxes
            ADD CONSTRAINT fk_boxes_type_office
            FOREIGN KEY (document_type_id, office_id)
            REFERENCES document_type_office (document_type_id, office_id)
            ON DELETE RESTRICT;

            ALTER TABLE documents
            ADD CONSTRAINT fk_documents_type_office
            FOREIGN KEY (document_type_id, office_id)
            REFERENCES document_type_office (document_type_id, office_id)
            ON DELETE RESTRICT;
        SQL);

        Schema::table('document_types', function (Blueprint $table) {
            $table->dropUnique(['office_id', 'trd_code']);
            $table->dropUnique(['id', 'office_id']);
            $table->dropConstrainedForeignId('office_id');
            $table->unique('trd_code');
            $table->unique('name');
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('folder_label');
            $table->unsignedSmallInteger('folder_number')->nullable()->after('shelf_level_id');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents
            ADD CONSTRAINT chk_document_folder_number CHECK (
                folder_number IS NULL OR folder_number >= 1
            );
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('ALTER TABLE documents DROP CONSTRAINT IF EXISTS chk_document_folder_number;');

        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('folder_number');
            $table->string('folder_label', 80)->nullable()->after('shelf_level_id');
        });

        Schema::table('document_types', function (Blueprint $table) {
            $table->dropUnique(['trd_code']);
            $table->dropUnique(['name']);
            $table->foreignId('office_id')
                ->nullable()
                ->after('id')
                ->constrained('offices')
                ->restrictOnDelete();
            $table->unique(['office_id', 'trd_code']);
            $table->unique(['id', 'office_id']);
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents DROP CONSTRAINT IF EXISTS fk_documents_type_office;
            ALTER TABLE boxes DROP CONSTRAINT IF EXISTS fk_boxes_type_office;
        SQL);

        Schema::dropIfExists('document_type_office');
    }
};
