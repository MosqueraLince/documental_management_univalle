<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Actions\RelocationActions;
use App\Models\Document;
use App\Services\Archive\DocumentCatalogService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar Documento';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Actualiza datos descriptivos o estado físico. Para cambiar su ubicación física usa la acción "Reubicar".';
    }

    protected function getHeaderActions(): array
    {
        return [
            RelocationActions::relocateDocument(
                fn () => $this->refreshFormData(['box_id', 'shelf_level_id', 'folder_number']),
            ),
            CommonActions::deleteRowAction()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->getRecord()) ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Document $record */
        $record = $this->getRecord();
        $data['storage_mode'] = $record->box_id !== null ? 'box' : 'loose';

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Document $record */
        return app(DocumentCatalogService::class)->update($record, $data);
    }
}
