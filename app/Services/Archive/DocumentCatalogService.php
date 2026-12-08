<?php

namespace App\Services\Archive;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentCatalogService
{
    public function __construct(
        protected BelongingValidationService $belongingValidator,
    ) {}

    public function generateCode(): string
    {
        $sequence = (int) DB::selectOne("SELECT nextval('doc_code_seq') AS seq")->seq;

        return sprintf('DOC-%s-%04d', now()->format('Y'), $sequence);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): Document
    {
        return DB::transaction(function () use ($data): Document {
            [$boxId, $shelfLevelId] = $this->resolveStorageTarget($data);

            $officeId = (int) $data['office_id'];
            $documentTypeId = (int) $data['document_type_id'];

            $this->belongingValidator->validateDocumentPlacement(
                $officeId,
                $documentTypeId,
                $boxId,
                $shelfLevelId,
            );

            $condition = $this->resolveCondition($data['condition'] ?? DocumentConditionEnum::GOOD);
            $availability = $condition === DocumentConditionEnum::LOST
                ? DocumentAvailabilityEnum::LOST
                : DocumentAvailabilityEnum::IN_ARCHIVE;

            return Document::query()->create([
                'code' => filled($data['code'] ?? null) ? $data['code'] : $this->generateCode(),
                'office_id' => $officeId,
                'document_type_id' => $documentTypeId,
                'box_id' => $boxId,
                'shelf_level_id' => $shelfLevelId,
                'folder_label' => filled($data['folder_label'] ?? null) ? trim((string) $data['folder_label']) : null,
                'title' => trim((string) $data['title']),
                'document_date' => $data['document_date'],
                'condition' => $condition,
                'availability' => $availability,
                'observations' => filled($data['observations'] ?? null) ? trim((string) $data['observations']) : null,
            ]);
        });
    }

    /**
     * Update descriptive metadata and physical condition without altering physical location (RN-07 / RN-08).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Document $document, array $data): Document
    {
        return DB::transaction(function () use ($document, $data): Document {
            $officeId = (int) ($data['office_id'] ?? $document->office_id);
            $documentTypeId = (int) ($data['document_type_id'] ?? $document->document_type_id);

            if ($officeId !== $document->office_id || $documentTypeId !== $document->document_type_id) {
                $this->belongingValidator->validateDocumentPlacement(
                    $officeId,
                    $documentTypeId,
                    $document->box_id,
                    $document->shelf_level_id,
                );
            }

            $newCondition = $this->resolveCondition($data['condition'] ?? $document->condition);
            $newAvailability = $document->availability;

            if ($newCondition === DocumentConditionEnum::LOST) {
                if ($document->availability === DocumentAvailabilityEnum::ON_LOAN) {
                    throw ValidationException::withMessages([
                        'condition' => 'No se puede marcar como extraviado un documento con salida activa. Cierra el trámite de salida primero.',
                    ]);
                }

                $newAvailability = DocumentAvailabilityEnum::LOST;
            } elseif ($document->condition === DocumentConditionEnum::LOST) {
                $newAvailability = DocumentAvailabilityEnum::IN_ARCHIVE;
            }

            $document->update([
                'office_id' => $officeId,
                'document_type_id' => $documentTypeId,
                'folder_label' => array_key_exists('folder_label', $data)
                    ? (filled($data['folder_label']) ? trim((string) $data['folder_label']) : null)
                    : $document->folder_label,
                'title' => array_key_exists('title', $data) ? trim((string) $data['title']) : $document->title,
                'document_date' => $data['document_date'] ?? $document->document_date,
                'condition' => $newCondition,
                'availability' => $newAvailability,
                'observations' => array_key_exists('observations', $data)
                    ? (filled($data['observations']) ? trim((string) $data['observations']) : null)
                    : $document->observations,
            ]);

            return $document->fresh(['office', 'documentType', 'box.shelfLevel.shelf', 'shelfLevel.shelf']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: int|null, 1: int|null}
     */
    protected function resolveStorageTarget(array $data): array
    {
        $mode = $data['storage_mode'] ?? null;

        if ($mode === 'box') {
            return [isset($data['box_id']) && $data['box_id'] !== '' ? (int) $data['box_id'] : null, null];
        }

        if ($mode === 'loose') {
            return [null, isset($data['shelf_level_id']) && $data['shelf_level_id'] !== '' ? (int) $data['shelf_level_id'] : null];
        }

        $boxId = isset($data['box_id']) && $data['box_id'] !== '' ? (int) $data['box_id'] : null;
        $shelfLevelId = isset($data['shelf_level_id']) && $data['shelf_level_id'] !== '' ? (int) $data['shelf_level_id'] : null;

        return [$boxId, $shelfLevelId];
    }

    protected function resolveCondition(DocumentConditionEnum|string $condition): DocumentConditionEnum
    {
        return $condition instanceof DocumentConditionEnum
            ? $condition
            : DocumentConditionEnum::from($condition);
    }
}
