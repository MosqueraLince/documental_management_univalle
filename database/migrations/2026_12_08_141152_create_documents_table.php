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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('office_id')
                ->constrained('offices')
                ->restrictOnDelete();
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->foreignId('box_id')
                ->nullable()
                ->constrained('boxes')
                ->restrictOnDelete();
            $table->foreignId('shelf_level_id')
                ->nullable()
                ->constrained('shelf_levels')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('folder_number')->nullable();
            $table->string('title', 255);
            $table->date('document_date');
            $table->string('condition', 30)->default('good');
            $table->string('availability', 30)->default('in_archive');
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->foreign(['document_type_id', 'office_id'], 'fk_documents_type_office')
                ->references(['document_type_id', 'office_id'])
                ->on('document_type_office')
                ->restrictOnDelete();

            $table->foreign(['box_id', 'document_type_id', 'office_id'], 'fk_documents_box_homogeneity')
                ->references(['id', 'document_type_id', 'office_id'])
                ->on('boxes')
                ->restrictOnDelete();

            $table->index(['document_date', 'office_id', 'document_type_id'], 'idx_documents_filter_exact');
            $table->index(['availability', 'condition'], 'idx_documents_availability_cond');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE documents
            ADD CONSTRAINT chk_document_location_xor CHECK (
                (box_id IS NOT NULL AND shelf_level_id IS NULL)
                OR
                (box_id IS NULL AND shelf_level_id IS NOT NULL)
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_lost_consistency CHECK (
                (condition = 'lost') = (availability = 'lost')
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_folder_number CHECK (
                folder_number IS NULL OR folder_number >= 1
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_condition_enum CHECK (
                condition IN ('good', 'fair', 'damaged', 'restoration', 'lost')
            );

            ALTER TABLE documents
            ADD CONSTRAINT chk_document_availability_enum CHECK (
                availability IN ('in_archive', 'on_loan', 'lost')
            );

            ALTER TABLE documents
            ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (
                setweight(to_tsvector('spanish', immutable_unaccent(coalesce(code, ''))), 'A') ||
                setweight(to_tsvector('spanish', immutable_unaccent(coalesce(title, ''))), 'A') ||
                setweight(to_tsvector('spanish', immutable_unaccent(coalesce(observations, ''))), 'B')
            ) STORED;

            CREATE INDEX idx_documents_search_vector
            ON documents USING GIN (search_vector);

            CREATE INDEX idx_documents_title_trgm
            ON documents USING GIN ((lower(immutable_unaccent(title))) gin_trgm_ops);

            CREATE INDEX idx_documents_box_id
            ON documents (box_id)
            WHERE box_id IS NOT NULL;

            CREATE INDEX idx_documents_shelf_level_id
            ON documents (shelf_level_id)
            WHERE shelf_level_id IS NOT NULL;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
