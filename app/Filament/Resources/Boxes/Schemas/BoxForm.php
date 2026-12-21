<?php

namespace App\Filament\Resources\Boxes\Schemas;

use App\Models\DocumentType;
use App\Models\Office;
use App\Models\ShelfLevel;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class BoxForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Identificación de la caja')
                    ->description('Cada caja física contiene documentos de una única oficina productora y un solo tipo documental.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Código de caja')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Ej. C-01'),
                        TextInput::make('label')
                            ->label('Rótulo / Etiqueta')
                            ->maxLength(150)
                            ->placeholder('Ej. Contratos Prestación de Servicios 2026'),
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
                            ->disabled(fn (Get $get): bool => ! $get('office_id'))
                            ->required()
                            ->placeholder(fn (Get $get): string => $get('office_id')
                                ? 'Selecciona un tipo documental'
                                : 'Selecciona primero la oficina'),
                    ]),
                Section::make('Ubicación física en estantería')
                    ->description('En edición directa la ubicación permanece bloqueada; usa la acción "Reubicar caja" para registrar traslados con motivo.')
                    ->schema([
                        Select::make('shelf_level_id')
                            ->label('Estantería / Nivel / Sección')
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
                            ->required()
                            ->placeholder(fn (Get $get): string => $get('office_id')
                                ? 'Selecciona una estantería y nivel'
                                : 'Selecciona primero la oficina'),
                        Textarea::make('notes')
                            ->label('Observaciones')
                            ->rows(2),
                    ]),
            ]);
    }
}
