<?php

namespace App\Filament\Resources\Boxes\Pages;

use App\Filament\Resources\Boxes\BoxResource;
use App\Services\Archive\BoxCatalogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateBox extends CreateRecord
{
    protected static string $resource = BoxResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Registrar Caja Física';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Asocia la caja a una oficina, un único tipo documental y una sección física permitida.';
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(BoxCatalogService::class)->create($data);
    }
}
