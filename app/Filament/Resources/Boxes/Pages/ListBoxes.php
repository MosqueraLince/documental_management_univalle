<?php

namespace App\Filament\Resources\Boxes\Pages;

use App\Filament\Resources\Boxes\BoxResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListBoxes extends ListRecords
{
    protected static string $resource = BoxResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Cajas Físicas';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Contenedores físicos homogéneos por tipo documental y oficina productora.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Registrar Caja'),
        ];
    }
}
