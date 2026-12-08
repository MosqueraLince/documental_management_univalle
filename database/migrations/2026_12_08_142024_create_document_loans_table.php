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
        Schema::create('document_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')
                ->constrained('documents')
                ->restrictOnDelete();
            $table->string('loan_code', 40)->unique();
            $table->string('requester_name', 150);
            $table->string('requester_office', 150);
            $table->string('commitment_form_ref', 80);
            $table->date('loan_date');
            $table->date('due_date');
            $table->timestamp('returned_at')->nullable();
            $table->boolean('certified_copy_delivered')->default(false);
            $table->text('loan_notes')->nullable();
            $table->text('return_notes')->nullable();
            $table->foreignId('registered_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['loan_date', 'returned_at'], 'idx_loans_report_date');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE document_loans
            ADD CONSTRAINT chk_loan_due_date CHECK (due_date >= loan_date);

            CREATE UNIQUE INDEX uq_active_loan_per_document
            ON document_loans (document_id)
            WHERE returned_at IS NULL;

            CREATE INDEX idx_loans_open_due_date
            ON document_loans (due_date ASC)
            WHERE returned_at IS NULL;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_loans');
    }
};
