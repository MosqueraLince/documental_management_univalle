<?php

namespace App\Services\Loans;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Models\Document;
use App\Models\DocumentLoan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentLoanService
{
    public function __construct(
        protected BusinessDayCalculator $businessDayCalculator,
    ) {}

    public function generateCode(): string
    {
        $sequence = (int) DB::selectOne("SELECT nextval('loan_code_seq') AS seq")->seq;

        return sprintf('SAL-%s-%04d', now()->format('Y'), $sequence);
    }

    /**
     * Register a physical loan backed by a commitment form and calculate the 5-business-day due date (RN-05, RN-06, RN-08).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function registerLoan(array $data, int $registeredBy): DocumentLoan
    {
        $requesterName = trim((string) ($data['requester_name'] ?? ''));
        $requesterOffice = trim((string) ($data['requester_office'] ?? ''));
        $commitmentRef = trim((string) ($data['commitment_form_ref'] ?? ''));

        if ($requesterName === '' || $requesterOffice === '' || $commitmentRef === '') {
            throw ValidationException::withMessages([
                'commitment_form_ref' => 'Solicitante, dependencia y referencia de la planilla de compromiso son obligatorios.',
            ]);
        }

        return DB::transaction(function () use ($data, $requesterName, $requesterOffice, $commitmentRef, $registeredBy): DocumentLoan {
            /** @var Document $document */
            $document = Document::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['document_id']);

            if ($document->condition === DocumentConditionEnum::LOST || $document->availability === DocumentAvailabilityEnum::LOST) {
                throw ValidationException::withMessages([
                    'document_id' => "El documento {$document->code} está marcado como Extraviado y no puede prestarse.",
                ]);
            }

            $activeLoan = DocumentLoan::query()
                ->where('document_id', $document->id)
                ->whereNull('returned_at')
                ->first();

            if ($document->availability === DocumentAvailabilityEnum::ON_LOAN || $activeLoan !== null) {
                $holder = $activeLoan
                    ? "{$activeLoan->requester_name} ({$activeLoan->requester_office})"
                    : 'otro solicitante';

                throw ValidationException::withMessages([
                    'document_id' => "El documento {$document->code} ya tiene una salida activa a nombre de {$holder}.",
                ]);
            }

            $loanDate = Carbon::parse($data['loan_date'] ?? today())->startOfDay();
            $dueDate = $this->businessDayCalculator->addBusinessDays($loanDate, 5);

            $loan = DocumentLoan::query()->create([
                'document_id' => $document->id,
                'loan_code' => filled($data['loan_code'] ?? null) ? $data['loan_code'] : $this->generateCode(),
                'requester_name' => $requesterName,
                'requester_office' => $requesterOffice,
                'commitment_form_ref' => $commitmentRef,
                'loan_date' => $loanDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'certified_copy_delivered' => false,
                'loan_notes' => filled($data['loan_notes'] ?? null) ? trim((string) $data['loan_notes']) : null,
                'registered_by' => $registeredBy,
            ]);

            $document->update([
                'availability' => DocumentAvailabilityEnum::ON_LOAN,
            ]);

            return $loan->load(['document.office', 'document.documentType', 'registeredBy']);
        });
    }

    /**
     * Close an active loan upon physical return and certified copy delivery confirmation.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function closeLoan(DocumentLoan $loan, array $data, int $closedBy): DocumentLoan
    {
        if (! (bool) ($data['certified_copy_delivered'] ?? false)) {
            throw ValidationException::withMessages([
                'certified_copy_delivered' => 'Debes confirmar la entrega de la copia autenticada al solicitante para cerrar el trámite.',
            ]);
        }

        return DB::transaction(function () use ($loan, $data, $closedBy): DocumentLoan {
            /** @var DocumentLoan $lockedLoan */
            $lockedLoan = DocumentLoan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->returned_at !== null) {
                throw ValidationException::withMessages([
                    'returned_at' => "La salida {$lockedLoan->loan_code} ya fue cerrada anteriormente.",
                ]);
            }

            /** @var Document $document */
            $document = Document::query()->lockForUpdate()->findOrFail($lockedLoan->document_id);

            $returnedAt = Carbon::parse($data['returned_at'] ?? now());

            $lockedLoan->update([
                'returned_at' => $returnedAt,
                'certified_copy_delivered' => true,
                'return_notes' => filled($data['return_notes'] ?? null) ? trim((string) $data['return_notes']) : null,
                'closed_by' => $closedBy,
            ]);

            $document->update([
                'availability' => $document->condition === DocumentConditionEnum::LOST
                    ? DocumentAvailabilityEnum::LOST
                    : DocumentAvailabilityEnum::IN_ARCHIVE,
            ]);

            return $lockedLoan->fresh(['document', 'registeredBy', 'closedBy']);
        });
    }
}
