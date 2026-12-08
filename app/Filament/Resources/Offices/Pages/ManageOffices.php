<?php

namespace App\Filament\Resources\Offices\Pages;

use App\Filament\Resources\Offices\OfficeResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageOffices extends ManageRecords
{
    protected static string $resource = OfficeResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Oficinas Productoras';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Dependencias universitarias autorizadas para clasificar documentos y asignar espacios físicos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Registrar Oficina'),
        ];
    }
}
