<?php

namespace App\Services\Archive;

use App\Models\Box;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BoxCatalogService
{
    public function __construct(
        protected BelongingValidationService $belongingValidator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): Box
    {
        return DB::transaction(function () use ($data): Box {
            $this->belongingValidator->validateBoxPlacement(
                (int) $data['office_id'],
                (int) $data['document_type_id'],
                (int) $data['shelf_level_id'],
            );

            return Box::query()->create($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Box $box, array $data): Box
    {
        return DB::transaction(function () use ($box, $data): Box {
            $newOfficeId = (int) ($data['office_id'] ?? $box->office_id);
            $newDocumentTypeId = (int) ($data['document_type_id'] ?? $box->document_type_id);
            $newShelfLevelId = (int) ($data['shelf_level_id'] ?? $box->shelf_level_id);

            if ($box->hasDocuments() && ($newOfficeId !== $box->office_id || $newDocumentTypeId !== $box->document_type_id)) {
                throw ValidationException::withMessages([
                    'document_type_id' => "No es posible cambiar la oficina o tipo documental de la caja {$box->code} porque ya contiene documentos catalogados.",
                ]);
            }

            $this->belongingValidator->validateBoxPlacement(
                $newOfficeId,
                $newDocumentTypeId,
                $newShelfLevelId,
            );

            $box->update($data);

            return $box->fresh(['shelfLevel.shelf', 'office', 'documentType']);
        });
    }
}
