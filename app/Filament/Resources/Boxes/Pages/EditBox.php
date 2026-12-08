<?php

namespace App\Filament\Resources\Boxes\Pages;

use App\Filament\Resources\Boxes\BoxResource;
use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Actions\RelocationActions;
use App\Models\Box;
use App\Services\Archive\BoxCatalogService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditBox extends EditRecord
{
    protected static string $resource = BoxResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar Caja Física';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Actualiza los metadatos de la caja manteniendo la regla de homogeneidad y pertenencia física.';
    }

    protected function getHeaderActions(): array
    {
        return [
            RelocationActions::relocateBox(
                fn () => $this->refreshFormData(['shelf_level_id']),
            ),
            CommonActions::deleteRowAction()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->getRecord()) ?? false),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Box $record */
        return app(BoxCatalogService::class)->update($record, $data);
    }
}
