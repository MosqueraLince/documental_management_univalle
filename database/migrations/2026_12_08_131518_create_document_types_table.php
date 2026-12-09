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
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('trd_code', 40)->unique();
            $table->string('name', 150)->unique();
            $table->unsignedSmallInteger('retention_years')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_type_office');
        Schema::dropIfExists('document_types');
    }
};
