<?php

namespace App\Filament\Resources\Shelves\Pages;

use App\Filament\Resources\Shelves\ShelfResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListShelves extends ListRecords
{
    protected static string $resource = ShelfResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Estanterías y Niveles';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Distribución física del cuarto de archivo y asignación de secciones por oficina productora.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Registrar Estantería'),
        ];
    }
}
