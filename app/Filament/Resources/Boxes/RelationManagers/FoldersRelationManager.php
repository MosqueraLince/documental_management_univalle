<?php

namespace App\Filament\Resources\Boxes\RelationManagers;

use App\Filament\Support\Actions\CommonActions;
use App\Models\Box;
use App\Models\Folder;
use App\Services\Archive\FolderService;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FoldersRelationManager extends RelationManager
{
    protected static string $relationship = 'folders';

    protected static ?string $title = 'Carpetas en esta caja';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('folder_number')
                    ->label('Número de carpeta')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(Folder::MAX_FOLDERS_PER_BOX)
                    ->prefix('Carpeta')
                    ->default(function (): ?int {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return $box->nextAvailableFolderNumber();
                    })
                    ->helperText('Cada caja admite hasta 10 carpetas numeradas del 1 al 10.')
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('start_date')
                    ->label('Fecha de inicio (opcional)')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->helperText('Si se deja vacío, se calcula automáticamente con los documentos.'),
                DatePicker::make('end_date')
                    ->label('Fecha de finalización (opcional)')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('start_date')
                    ->helperText('Un rango manual prevalece sobre el cálculo automático.'),
                Textarea::make('notes')
                    ->label('Observaciones')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withCount('documents')
                ->withExists('documents')
                ->withMin('documents', 'start_date')
                ->withMax('documents', 'end_date'))
            ->defaultSort('folder_number', 'asc')
            ->columns([
                TextColumn::make('folder_number')
                    ->label('CARPETA')
                    ->formatStateUsing(fn (int $state): string => "Carpeta {$state}")
                    ->weight('semibold')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(),
                TextColumn::make('effective_date_range_label')
                    ->label('RANGO DE FECHAS')
                    ->description(function (Folder $record): string {
                        if ($record->hasManualDateRange()) {
                            return 'Definido manualmente';
                        }

                        if ($record->effectiveStartDate() !== null || $record->effectiveEndDate() !== null) {
                            return 'Calculado desde documentos';
                        }

                        return 'Sin rango definido';
                    })
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                TextColumn::make('documents_count')
                    ->label('DOCUMENTOS')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('OBSERVACIONES')
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nueva carpeta')
                    ->icon('heroicon-m-plus')
                    ->modalHeading('Crear carpeta en esta caja')
                    ->modalSubmitActionLabel('Crear carpeta')
                    ->visible(function (): bool {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return $box->folders()->count() < Folder::MAX_FOLDERS_PER_BOX;
                    })
                    ->using(function (array $data): Model {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return app(FolderService::class)->create($box, $data);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar')
                    ->icon('heroicon-m-pencil-square')
                    ->modalHeading('Editar carpeta')
                    ->modalSubmitActionLabel('Guardar cambios')
                    ->using(function (Model $record, array $data): Model {
                        /** @var Folder $record */
                        return app(FolderService::class)->update($record, $data);
                    }),
                CommonActions::deleteRowAction()
                    ->visible(fn (Folder $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('Esta caja aún no tiene carpetas')
            ->emptyStateDescription('Agrega hasta 10 carpetas numeradas (1 al 10) según las necesites.');
    }
}
