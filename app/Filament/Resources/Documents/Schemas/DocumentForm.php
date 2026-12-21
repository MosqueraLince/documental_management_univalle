<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Enums\DocumentConditionEnum;
use App\Enums\PermissionEnum;
use App\Models\Box;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\ShelfLevel;
use App\Services\Archive\BoxCatalogService;
use App\Services\Archive\FolderService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Clasificación e identificación')
                    ->columns(2)
                    ->schema([
                        Select::make('office_id')
                            ->label('Oficina productora')
                            ->options(fn (): array => Office::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('document_type_id', null);
                                $set('box_id', null);
                                $set('folder_id', null);
                                $set('shelf_level_id', null);
                            })
                            ->required(),
                        Select::make('document_type_id')
                            ->label('Tipo documental (TRD)')
                            ->options(function (Get $get): array {
                                $officeId = $get('office_id');

                                if (! $officeId) {
                                    return [];
                                }

                                return DocumentType::query()
                                    ->whereHas('offices', fn ($query) => $query->whereKey($officeId))
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn (DocumentType $type): array => [
                                        $type->id => "{$type->trd_code} · {$type->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->live()
                            ->disabled(fn (Get $get): bool => ! $get('office_id'))
                            ->afterStateUpdated(function (Set $set): void {
                                $set('box_id', null);
                                $set('folder_id', null);
                            })
                            ->required()
                            ->placeholder(fn (Get $get): string => $get('office_id')
                                ? 'Selecciona un tipo documental'
                                : 'Selecciona primero la oficina'),
                        TextInput::make('title')
                            ->label('Nombre / Asunto del documento')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->placeholder('Ej. Contrato prestación de servicios — María Pérez'),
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
                        Select::make('condition')
                            ->label('Estado físico')
                            ->options(DocumentConditionEnum::class)
                            ->default(DocumentConditionEnum::GOOD->value)
                            ->required(),
                        Textarea::make('observations')
                            ->label('Observaciones de conservación')
                            ->rows(2)
                            ->columnSpanFull()
                            ->placeholder('Opcional: anotaciones sobre deterioro o folios.'),
                    ]),
                Section::make('Ubicación física en bodega')
                    ->description('En edición directa los campos de ubicación física permanecen bloqueados; usa la acción "Reubicar" para registrar traslados con motivo.')
                    ->columns(2)
                    ->schema([
                        Radio::make('storage_mode')
                            ->label('Modalidad de almacenamiento')
                            ->options([
                                'box' => 'En caja',
                                'loose' => 'Material suelto',
                            ])
                            ->inline()
                            ->default('box')
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                if ($state === 'box') {
                                    $set('shelf_level_id', null);
                                } else {
                                    $set('box_id', null);
                                    $set('folder_id', null);
                                }
                            })
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('box_id')
                            ->label('Caja física')
                            ->visible(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                            ->options(function (Get $get): array {
                                $officeId = $get('office_id');
                                $documentTypeId = $get('document_type_id');

                                if (! $officeId || ! $documentTypeId) {
                                    return [];
                                }

                                return Box::query()
                                    ->with('shelfLevel.shelf')
                                    ->where('office_id', $officeId)
                                    ->where('document_type_id', $documentTypeId)
                                    ->orderBy('code')
                                    ->get()
                                    ->mapWithKeys(function (Box $box): array {
                                        $label = $box->label ? " — {$box->label}" : '';

                                        return [
                                            $box->id => "{$box->code}{$label} ({$box->topographic_location})",
                                        ];
                                    })
                                    ->all();
                            })
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('folder_id', null);
                            })
                            ->disabled(fn (Get $get, string $operation): bool => $operation === 'edit'
                                || ! $get('office_id')
                                || ! $get('document_type_id'))
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->helperText(function (Get $get): ?string {
                                $boxId = $get('box_id');

                                if (! $boxId) {
                                    return null;
                                }

                                $box = Box::query()->with('shelfLevel.shelf')->find($boxId);

                                return $box ? "Ubicación heredada: {$box->topographic_location}" : null;
                            })
                            ->createOptionForm(function (Get $get, string $operation): ?array {
                                $officeId = $get('office_id');
                                $documentTypeId = $get('document_type_id');

                                if ($operation === 'edit' || ! $officeId || ! $documentTypeId || ! (auth()->user()?->hasPermission(PermissionEnum::STRUCTURE_MANAGE) ?? false)) {
                                    return null;
                                }

                                return [
                                    TextInput::make('code')
                                        ->label('Código de caja')
                                        ->required()
                                        ->maxLength(30)
                                        ->unique('boxes', 'code')
                                        ->placeholder('Ej. C-05'),
                                    TextInput::make('label')
                                        ->label('Rótulo / Etiqueta')
                                        ->maxLength(150)
                                        ->placeholder('Opcional'),
                                    Select::make('shelf_level_id')
                                        ->label('Estantería / Nivel / Sección')
                                        ->options(fn (): array => ShelfLevel::query()
                                            ->with('shelf')
                                            ->where(function ($query) use ($officeId): void {
                                                $query->where('office_id', $officeId)
                                                    ->orWhereNull('office_id');
                                            })
                                            ->orderBy('shelf_id')
                                            ->orderBy('level_number')
                                            ->get()
                                            ->mapWithKeys(fn (ShelfLevel $level): array => [
                                                $level->id => "{$level->shelf->code} · {$level->code} · {$level->section_name}",
                                            ])
                                            ->all())
                                        ->searchable()
                                        ->required(),
                                ];
                            })
                            ->createOptionModalHeading('Crear nueva caja')
                            ->createOptionUsing(function (array $data, Get $get): int {
                                return app(BoxCatalogService::class)->create([
                                    ...$data,
                                    'office_id' => (int) $get('office_id'),
                                    'document_type_id' => (int) $get('document_type_id'),
                                ])->id;
                            })
                            ->required(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                            ->placeholder(fn (Get $get): string => ($get('office_id') && $get('document_type_id'))
                                ? 'Selecciona una caja'
                                : 'Selecciona oficina y tipo documental'),
                        Select::make('folder_id')
                            ->label('Carpeta (1 a 10)')
                            ->visible(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                            ->options(function (Get $get): array {
                                $boxId = $get('box_id');

                                if (! $boxId) {
                                    return [];
                                }

                                return Folder::query()
                                    ->where('box_id', $boxId)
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
                            ->disabled(fn (Get $get, string $operation): bool => $operation === 'edit' || ! $get('box_id'))
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->createOptionForm(function (Get $get, string $operation): ?array {
                                $boxId = $get('box_id');

                                if ($operation === 'edit' || ! $boxId || ! (auth()->user()?->hasPermission(PermissionEnum::STRUCTURE_MANAGE) ?? false)) {
                                    return null;
                                }

                                $box = Box::query()->find($boxId);

                                if (! $box || $box->folders()->count() >= Folder::MAX_FOLDERS_PER_BOX) {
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
                            ->createOptionModalHeading('Crear nueva carpeta en esta caja')
                            ->createOptionUsing(function (array $data, Get $get): int {
                                $box = Box::query()->findOrFail((int) $get('box_id'));

                                return app(FolderService::class)->create($box, $data)->id;
                            })
                            ->required(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                            ->placeholder(fn (Get $get): string => $get('box_id')
                                ? 'Selecciona o crea una carpeta'
                                : 'Selecciona primero una caja'),
                        Placeholder::make('folder_date_warning')
                            ->label('Aviso de fechas')
                            ->visible(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box'
                                && self::resolveDateWarning($get) !== null)
                            ->content(fn (Get $get): string => self::resolveDateWarning($get) ?? '')
                            ->extraAttributes([
                                'role' => 'alert',
                                'class' => 'rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/40 dark:text-amber-200',
                            ])
                            ->columnSpanFull(),
                        Select::make('shelf_level_id')
                            ->label('Estantería / Nivel / Sección (material suelto)')
                            ->visible(fn (Get $get): bool => $get('storage_mode') === 'loose')
                            ->options(function (Get $get): array {
                                $officeId = $get('office_id');

                                if (! $officeId) {
                                    return [];
                                }

                                return ShelfLevel::query()
                                    ->with('shelf')
                                    ->where(function ($query) use ($officeId): void {
                                        $query->where('office_id', $officeId)
                                            ->orWhereNull('office_id');
                                    })
                                    ->orderBy('shelf_id')
                                    ->orderBy('level_number')
                                    ->get()
                                    ->mapWithKeys(fn (ShelfLevel $level): array => [
                                        $level->id => "{$level->shelf->code} · {$level->code} · {$level->section_name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->disabled(fn (Get $get, string $operation): bool => $operation === 'edit' || ! $get('office_id'))
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->required(fn (Get $get): bool => $get('storage_mode') === 'loose')
                            ->columnSpanFull()
                            ->placeholder(fn (Get $get): string => $get('office_id')
                                ? 'Selecciona una estantería y nivel'
                                : 'Selecciona primero la oficina'),
                    ]),
            ]);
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
