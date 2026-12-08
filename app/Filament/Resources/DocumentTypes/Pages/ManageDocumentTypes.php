<?php

namespace App\Filament\Resources\DocumentTypes\Pages;

use App\Filament\Resources\DocumentTypes\DocumentTypeResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageDocumentTypes extends ManageRecords
{
    protected static string $resource = DocumentTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Tipos Documentales (TRD)';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Series documentales vinculadas a su oficina productora conforme a la Tabla de Retención Documental.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Registrar Tipo Documental'),
        ];
    }
}
