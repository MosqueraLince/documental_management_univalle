<?php

namespace App\Filament\Resources\Shelves\Pages;

use App\Filament\Resources\Shelves\ShelfResource;
use App\Filament\Support\Actions\CommonActions;
use App\Models\Shelf;
use App\Services\Archive\ShelfService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditShelf extends EditRecord
{
    protected static string $resource = ShelfResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Editar Estantería';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Actualiza los niveles o secciones. Si un nivel ya contiene archivos, no podrá cambiarse su oficina propietaria.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::deleteRowAction()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->getRecord()) ?? false)
                ->using(fn (Shelf $record) => app(ShelfService::class)->delete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Shelf $record */
        $record = $this->getRecord();
        $data['levels'] = $record->levels()
            ->get(['id', 'code', 'level_number', 'section_name', 'office_id'])
            ->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Shelf $record */
        return app(ShelfService::class)->update($record, $data);
    }
}
