<?php

namespace App\Filament\Resources\Boxes\RelationManagers;

use App\Enums\DocumentConditionEnum;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\Box;
use App\Models\Document;
use App\Models\Folder;
use App\Services\Archive\DocumentCatalogService;
use App\Services\Archive\FolderService;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documentos en esta caja';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')
                    ->label('Nombre / Asunto del documento')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull()
                    ->placeholder('Ej. Contrato prestación de servicios — Juan López'),
                DatePicker::make('start_date')
                    ->label('Fecha de inicio')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->live(),
                DatePicker::make('end_date')
                    ->label('Fecha de finalización')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('start_date')
                    ->live(),
                Select::make('folder_id')
                    ->label('Carpeta')
                    ->options(function (): array {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return $box->folders()
                            ->withMin('documents', 'start_date')
                            ->withMax('documents', 'end_date')
                            ->orderBy('folder_number')
                            ->get()
                            ->mapWithKeys(fn (Folder $folder): array => [
                                $folder->id => "{$folder->label} ({$folder->effective_date_range_label})",
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->live()
                    ->required()
                    ->placeholder('Selecciona una carpeta')
                    ->createOptionForm(function (): ?array {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        if ($box->folders()->count() >= Folder::MAX_FOLDERS_PER_BOX) {
                            return null;
                        }

                        return [
                            TextInput::make('folder_number')
                                ->label('Número de carpeta')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(Folder::MAX_FOLDERS_PER_BOX)
                                ->prefix('Carpeta')
                                ->default(fn (): ?int => $box->nextAvailableFolderNumber())
                                ->required(),
                            DatePicker::make('start_date')
                                ->label('Fecha de inicio (opcional)')
                                ->native(false)
                                ->displayFormat('d/m/Y'),
                            DatePicker::make('end_date')
                                ->label('Fecha de finalización (opcional)')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->afterOrEqual('start_date'),
                        ];
                    })
                    ->createOptionUsing(function (array $data): int {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return app(FolderService::class)->create($box, $data)->id;
                    }),
                Select::make('condition')
                    ->label('Estado físico')
                    ->options(DocumentConditionEnum::class)
                    ->default(DocumentConditionEnum::GOOD->value)
                    ->required(),
                Placeholder::make('folder_date_warning')
                    ->label('Aviso de fechas')
                    ->visible(fn (Get $get): bool => self::resolveDateWarning($get) !== null)
                    ->content(fn (Get $get): string => self::resolveDateWarning($get) ?? '')
                    ->extraAttributes([
                        'role' => 'alert',
                        'class' => 'rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/40 dark:text-amber-200',
                    ])
                    ->columnSpanFull(),
                Textarea::make('observations')
                    ->label('Observaciones')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('folder'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('DOCUMENTO')
                    ->weight('semibold')
                    ->description(fn (Document $record): string => $record->code)
                    ->searchable(['title', 'code'])
                    ->wrap(),
                TextColumn::make('date_range_label')
                    ->label('FECHAS')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('start_date', $direction)),
                TextColumn::make('folder.folder_number')
                    ->label('CARPETA')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? "Carpeta {$state}" : '—')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::badgeColumn('condition', 'ESTADO FÍSICO'),
                CommonColumns::badgeColumn('availability', 'DISPONIBILIDAD'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar documento')
                    ->icon('heroicon-m-plus')
                    ->modalHeading('Agregar documento a esta caja')
                    ->modalSubmitActionLabel('Registrar documento')
                    ->using(function (array $data): Model {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return app(DocumentCatalogService::class)->create([
                            ...$data,
                            'office_id' => $box->office_id,
                            'document_type_id' => $box->document_type_id,
                            'storage_mode' => 'box',
                            'box_id' => $box->id,
                        ]);
                    }),
            ])
            ->emptyStateHeading('Esta caja aún no tiene documentos')
            ->emptyStateDescription('Usa "Agregar documento" para catalogar expedientes heredando automáticamente la oficina y el tipo documental.');
    }

    protected static function resolveDateWarning(Get $get): ?string
    {
        $folderId = $get('folder_id');
        $startDate = $get('start_date');
        $endDate = $get('end_date');

        if (! $folderId || blank($startDate) || blank($endDate)) {
            return null;
        }

        /** @var array<string, string|null> $cache */
        static $cache = [];

        $cacheKey = "{$folderId}|{$startDate}|{$endDate}";

        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        if (count($cache) >= 50) {
            $cache = [];
        }

        $folder = Folder::query()
            ->withMin('documents', 'start_date')
            ->withMax('documents', 'end_date')
            ->find($folderId);

        return $cache[$cacheKey] = app(FolderService::class)->getDateMismatchWarning(
            $folder,
            $startDate,
            $endDate,
        );
    }
}
