<?php

namespace App\Services\Archive;

use App\Models\Box;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\ShelfLevel;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BelongingValidationService
{
    /**
     * RN-01: Verify that the DocumentType belongs to the selected Office.
     *
     * @throws ValidationException
     */
    public function validateDocumentTypeBelongsToOffice(
        int $documentTypeId,
        int $officeId,
        string $field = 'document_type_id',
    ): DocumentType {
        $documentType = DocumentType::query()->findOrFail($documentTypeId);

        if (! $documentType->offices()->whereKey($officeId)->exists()) {
            $targetOffice = Office::query()->find($officeId);
            $targetName = $targetOffice?->name ?? 'seleccionada';

            throw ValidationException::withMessages([
                $field => "El tipo documental '{$documentType->name}' no está autorizado para la oficina {$targetName} según la TRD.",
            ]);
        }

        return $documentType;
    }

    /**
     * RN-02: Verify that the ShelfLevel allows records from the given Office.
     *
     * @throws ValidationException
     */
    public function validateShelfLevelAllowsOffice(
        int $shelfLevelId,
        int $officeId,
        string $field = 'shelf_level_id',
    ): ShelfLevel {
        $shelfLevel = ShelfLevel::query()->with(['shelf', 'office'])->findOrFail($shelfLevelId);

        if ($shelfLevel->office_id !== null && $shelfLevel->office_id !== $officeId) {
            throw ValidationException::withMessages([
                $field => "No es posible asignar este registro al Nivel {$shelfLevel->code} ({$shelfLevel->section_name}) porque pertenece a la oficina {$shelfLevel->office->name}.",
            ]);
        }

        return $shelfLevel;
    }

    /**
     * Validate RN-01 and RN-02 when creating or relocating a Box.
     *
     * @throws ValidationException
     */
    public function validateBoxPlacement(int $officeId, int $documentTypeId, int $shelfLevelId): void
    {
        $this->validateDocumentTypeBelongsToOffice($documentTypeId, $officeId);
        $this->validateShelfLevelAllowsOffice($shelfLevelId, $officeId);
    }

    /**
     * RN-09: Validate that end_date is not earlier than start_date when both are provided.
     *
     * @throws ValidationException
     */
    public function validateDateRange(mixed $startDate, mixed $endDate, string $endField = 'end_date'): void
    {
        if (blank($startDate) || blank($endDate)) {
            return;
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                $endField => 'La fecha de finalización no puede ser anterior a la fecha de inicio.',
            ]);
        }
    }

    /**
     * RN-01, RN-02, RN-03, RN-04: Validate physical placement of a Document (in Box+Folder or loose on ShelfLevel).
     *
     * @throws ValidationException
     */
    public function validateDocumentPlacement(
        int $officeId,
        int $documentTypeId,
        ?int $boxId,
        ?int $shelfLevelId,
        ?int $folderId = null,
    ): void {
        $hasBox = $boxId !== null;
        $hasLevel = $shelfLevelId !== null;

        if ($hasBox === $hasLevel) {
            throw ValidationException::withMessages([
                'box_id' => 'El documento debe ubicarse exactamente dentro de una caja o directamente en un nivel como material suelto.',
            ]);
        }

        $this->validateDocumentTypeBelongsToOffice($documentTypeId, $officeId);

        if ($hasBox) {
            $this->validateDocumentInBox($officeId, $documentTypeId, $boxId, $folderId);

            return;
        }

        if ($folderId !== null) {
            throw ValidationException::withMessages([
                'folder_id' => 'El material suelto no puede asignarse a una carpeta de caja.',
            ]);
        }

        $this->validateShelfLevelAllowsOffice($shelfLevelId, $officeId);
    }

    /**
     * RN-03 & RN-04: Verify Box homogeneity (same Office and DocumentType) and Folder membership.
     *
     * @throws ValidationException
     */
    protected function validateDocumentInBox(int $officeId, int $documentTypeId, int $boxId, ?int $folderId): void
    {
        $box = Box::query()->with(['office', 'documentType', 'shelfLevel'])->findOrFail($boxId);

        if ($box->office_id !== $officeId || $box->document_type_id !== $documentTypeId) {
            throw ValidationException::withMessages([
                'box_id' => "La caja {$box->code} solo admite documentos de tipo '{$box->documentType->name}' de la oficina {$box->office->name}.",
            ]);
        }

        if ($folderId === null) {
            throw ValidationException::withMessages([
                'folder_id' => "Debes seleccionar una carpeta dentro de la caja {$box->code}.",
            ]);
        }

        $folder = Folder::query()->find($folderId);

        if ($folder === null || $folder->box_id !== $box->id) {
            throw ValidationException::withMessages([
                'folder_id' => "La carpeta seleccionada no pertenece a la caja {$box->code}.",
            ]);
        }

        $this->validateShelfLevelAllowsOffice($box->shelf_level_id, $officeId, 'box_id');
    }
}
