<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Services\Archive\DocumentCatalogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Registrar documento';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Cataloga expedientes en caja o como material suelto. Usa "Crear y crear otro" para conservar la ubicación actual.';
    }

    /**
     * Sticky Context: preserve office, TRD type, storage mode, and container between consecutive entries.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preserveFormDataWhenCreatingAnother(array $data): array
    {
        return Arr::only($data, [
            'office_id',
            'document_type_id',
            'storage_mode',
            'box_id',
            'folder_id',
            'shelf_level_id',
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(DocumentCatalogService::class)->create($data);
    }
}
