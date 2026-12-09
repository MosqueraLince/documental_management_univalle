<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shelf_level_id')
                ->constrained('shelf_levels')
                ->restrictOnDelete();
            $table->foreignId('office_id')
                ->constrained('offices')
                ->restrictOnDelete();
            $table->foreignId('document_type_id')
                ->constrained('document_types')
                ->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('label', 150)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign(['document_type_id', 'office_id'], 'fk_boxes_type_office')
                ->references(['document_type_id', 'office_id'])
                ->on('document_type_office')
                ->restrictOnDelete();

            $table->unique(['id', 'document_type_id', 'office_id'], 'uq_boxes_homogeneity');
            $table->index('shelf_level_id', 'idx_boxes_shelf_level_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('boxes');
    }
};
