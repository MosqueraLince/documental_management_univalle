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
        Schema::create('shelf_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shelf_id')
                ->constrained('shelves')
                ->restrictOnDelete();
            $table->foreignId('office_id')
                ->nullable()
                ->constrained('offices')
                ->restrictOnDelete();
            $table->string('code', 20);
            $table->string('section_name', 120);
            $table->unsignedSmallInteger('level_number');
            $table->timestamps();

            $table->unique(['shelf_id', 'code']);
            $table->unique(['id', 'office_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shelf_levels');
    }
};
