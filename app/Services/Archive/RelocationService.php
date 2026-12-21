<?php

namespace App\Services\Archive;

use App\Models\Box;
use App\Models\Document;
use App\Models\RelocationLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RelocationService
{
    public function __construct(
        protected BelongingValidationService $belongingValidator,
    ) {}

    /**
     * Relocate an individual document (to another box or as loose material on a shelf level) with immutable audit log.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function relocateDocument(Document $document, array $data, int $movedBy): RelocationLog
    {
        $reason = trim((string) ($data['reason'] ?? ''));

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Debes indicar un motivo de al menos 10 caracteres para registrar la reubicación.',
            ]);
        }

        $mode = $data['storage_mode'] ?? null;
        $toBoxId = $mode === 'loose'
            ? null
            : (isset($data['to_box_id']) && $data['to_box_id'] !== '' ? (int) $data['to_box_id'] : null);
        $toFolderId = $mode === 'loose'
            ? null
            : (isset($data['to_folder_id']) && $data['to_folder_id'] !== '' ? (int) $data['to_folder_id'] : null);
        $toShelfLevelId = $mode === 'box'
            ? null
            : (isset($data['to_shelf_level_id']) && $data['to_shelf_level_id'] !== '' ? (int) $data['to_shelf_level_id'] : null);

        return DB::transaction(function () use ($document, $reason, $toBoxId, $toFolderId, $toShelfLevelId, $movedBy): RelocationLog {
            $document->loadMissing('box');

            $this->belongingValidator->validateDocumentPlacement(
                $document->office_id,
                $document->document_type_id,
                $toBoxId,
                $toShelfLevelId,
                $toFolderId,
            );

            $fromBoxId = $document->box_id;
            $fromFolderId = $document->folder_id;
            $fromShelfLevelId = $fromBoxId !== null
                ? (int) $document->box->shelf_level_id
                : (int) $document->shelf_level_id;

            $effectiveToShelfLevelId = $toBoxId !== null
                ? (int) Box::query()->findOrFail($toBoxId)->shelf_level_id
                : (int) $toShelfLevelId;

            $document->update([
                'box_id' => $toBoxId,
                'folder_id' => $toFolderId,
                'shelf_level_id' => $toShelfLevelId,
            ]);

            return RelocationLog::query()->create([
                'document_id' => $document->id,
                'box_id' => null,
                'from_shelf_level_id' => $fromShelfLevelId,
                'from_box_id' => $fromBoxId,
                'from_folder_id' => $fromFolderId,
                'to_shelf_level_id' => $effectiveToShelfLevelId,
                'to_box_id' => $toBoxId,
                'to_folder_id' => $toFolderId,
                'reason' => $reason,
                'moved_by' => $movedBy,
                'moved_at' => now(),
            ]);
        });
    }

    /**
     * Relocate an entire physical box to another allowed shelf level; contained documents inherit automatically.
     *
     * @throws ValidationException
     */
    public function relocateBox(Box $box, int $toShelfLevelId, string $reason, int $movedBy): RelocationLog
    {
        $cleanReason = trim($reason);

        if (mb_strlen($cleanReason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Debes indicar un motivo de al menos 10 caracteres para registrar el traslado de la caja.',
            ]);
        }

        return DB::transaction(function () use ($box, $toShelfLevelId, $cleanReason, $movedBy): RelocationLog {
            $this->belongingValidator->validateShelfLevelAllowsOffice(
                $toShelfLevelId,
                $box->office_id,
                'to_shelf_level_id',
            );

            $fromShelfLevelId = $box->shelf_level_id;

            $box->update([
                'shelf_level_id' => $toShelfLevelId,
            ]);

            return RelocationLog::query()->create([
                'document_id' => null,
                'box_id' => $box->id,
                'from_shelf_level_id' => $fromShelfLevelId,
                'from_box_id' => null,
                'to_shelf_level_id' => $toShelfLevelId,
                'to_box_id' => null,
                'reason' => $cleanReason,
                'moved_by' => $movedBy,
                'moved_at' => now(),
            ]);
        });
    }
}
