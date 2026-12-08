<?php

namespace App\Filament\Resources\Shelves\Pages;

use App\Filament\Resources\Shelves\ShelfResource;
use App\Services\Archive\ShelfService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateShelf extends CreateRecord
{
    protected static string $resource = ShelfResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Registrar Estantería';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Define la estantería física, sus niveles y la oficina propietaria de cada sección.';
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(ShelfService::class)->create($data);
    }
}
