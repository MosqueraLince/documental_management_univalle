<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListDocuments extends ListRecords
{
    protected static string $resource = DocumentResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Documentos';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Buscador, localización topográfica y control de disponibilidad en depósito.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Nuevo documento'),
        ];
    }
}
