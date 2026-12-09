<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Enums\DocumentConditionEnum;
use App\Models\Box;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\ShelfLevel;
use Filament\Forms\Components\DatePicker;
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
                Section::make('Clasificación e Identificación')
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
                            ->afterStateUpdated(function (Set $set): void {
                                $set('box_id', null);
                            })
                            ->required()
                            ->placeholder('Selecciona primero la oficina'),
                        TextInput::make('title')
                            ->label('Nombre / Asunto del documento')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->placeholder('Ej. Contrato prestación de servicios — María Pérez'),
                        DatePicker::make('document_date')
                            ->label('Fecha exacta del documento')
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y'),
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
                Section::make('Ubicación Física en Bodega (RN-02, RN-03, RN-04)')
                    ->description('En edición directa los campos de ubicación física permanecen bloqueados; usa la acción "Reubicar" para registrar traslados con motivo (RN-07).')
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
                                }
                            })
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->required(),
                        TextInput::make('folder_number')
                            ->label('N° de carpeta (opcional)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(999)
                            ->prefix('Carpeta')
                            ->placeholder('Ej. 1'),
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
                            ->helperText(function (Get $get): ?string {
                                $boxId = $get('box_id');

                                if (! $boxId) {
                                    return null;
                                }

                                $box = Box::query()->with('shelfLevel.shelf')->find($boxId);

                                return $box ? "Ubicación heredada: {$box->topographic_location}" : null;
                            })
                            ->required(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->columnSpanFull()
                            ->placeholder('Selecciona oficina y tipo documental'),
                        Select::make('shelf_level_id')
                            ->label('Estantería / Nivel / Sección (Material suelto)')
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
                            ->required(fn (Get $get): bool => $get('storage_mode') === 'loose')
                            ->disabledOn('edit')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create')
                            ->columnSpanFull()
                            ->placeholder('Selecciona primero la oficina'),
                    ]),
            ]);
    }
}
