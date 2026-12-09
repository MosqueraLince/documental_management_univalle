<?php

namespace App\Filament\Support\Actions;

use App\Models\Box;
use App\Models\Document;
use App\Models\ShelfLevel;
use App\Services\Archive\RelocationService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class RelocationActions
{
    public static function relocateDocument(?Closure $afterRelocate = null): Action
    {
        return Action::make('relocate')
            ->label('Reubicar')
            ->icon('heroicon-m-arrows-right-left')
            ->color('gray')
            ->modalHeading('Reubicar Documento')
            ->modalDescription(fn (Document $record): string => "Ubicación actual: {$record->topographic_location}")
            ->form(fn (Document $record): array => [
                Radio::make('storage_mode')
                    ->label('Nueva modalidad')
                    ->options([
                        'box' => 'En caja',
                        'loose' => 'Material suelto',
                    ])
                    ->inline()
                    ->default($record->box_id !== null ? 'box' : 'loose')
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if ($state === 'box') {
                            $set('to_shelf_level_id', null);
                        } else {
                            $set('to_box_id', null);
                        }
                    })
                    ->required(),
                Select::make('to_box_id')
                    ->label('Caja destino')
                    ->visible(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box')
                    ->options(fn (): array => Box::query()
                        ->with('shelfLevel.shelf')
                        ->where('office_id', $record->office_id)
                        ->where('document_type_id', $record->document_type_id)
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(fn (Box $box): array => [
                            $box->id => "{$box->code} ({$box->topographic_location})",
                        ])
                        ->all())
                    ->searchable()
                    ->required(fn (Get $get): bool => ($get('storage_mode') ?? 'box') === 'box'),
                Select::make('to_shelf_level_id')
                    ->label('Nivel / Sección destino (Material suelto)')
                    ->visible(fn (Get $get): bool => $get('storage_mode') === 'loose')
                    ->options(fn (): array => ShelfLevel::query()
                        ->with('shelf')
                        ->where(function ($query) use ($record): void {
                            $query->where('office_id', $record->office_id)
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
                    ->required(fn (Get $get): bool => $get('storage_mode') === 'loose'),
                TextInput::make('folder_number')
                    ->label('N° de carpeta (opcional)')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->prefix('Carpeta')
                    ->default($record->folder_number),
                Textarea::make('reason')
                    ->label('Motivo del traslado')
                    ->required()
                    ->minLength(10)
                    ->rows(2)
                    ->placeholder('Ej. Reorganización por espacio en estante 2'),
            ])
            ->action(function (Document $record, array $data) use ($afterRelocate): void {
                app(RelocationService::class)->relocateDocument(
                    $record,
                    $data,
                    (int) auth()->id(),
                );

                Notification::make()
                    ->success()
                    ->title("Documento {$record->code} reubicado correctamente.")
                    ->send();

                if ($afterRelocate !== null) {
                    $afterRelocate($record);
                }
            });
    }

    public static function relocateBox(?Closure $afterRelocate = null): Action
    {
        return Action::make('relocateBox')
            ->label('Reubicar caja')
            ->icon('heroicon-m-arrows-right-left')
            ->color('gray')
            ->modalHeading('Reubicar Caja Física')
            ->modalDescription(function (Box $record): string {
                $docCount = $record->documents()->count();

                return "Ubicación actual: {$record->topographic_location}. Esta acción actualizará automáticamente la ubicación de los {$docCount} documentos contenidos en esta caja.";
            })
            ->form(fn (Box $record): array => [
                Select::make('to_shelf_level_id')
                    ->label('Nivel / Sección destino')
                    ->options(fn (): array => ShelfLevel::query()
                        ->with('shelf')
                        ->where(function ($query) use ($record): void {
                            $query->where('office_id', $record->office_id)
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
                Textarea::make('reason')
                    ->label('Motivo del traslado')
                    ->required()
                    ->minLength(10)
                    ->rows(2)
                    ->placeholder('Ej. Reorganización por capacidad en estantería 3'),
            ])
            ->action(function (Box $record, array $data) use ($afterRelocate): void {
                app(RelocationService::class)->relocateBox(
                    $record,
                    (int) $data['to_shelf_level_id'],
                    (string) $data['reason'],
                    (int) auth()->id(),
                );

                $freshBox = $record->fresh(['shelfLevel.shelf']);

                Notification::make()
                    ->success()
                    ->title("Caja {$record->code} reubicada a {$freshBox?->topographic_location}.")
                    ->send();

                if ($afterRelocate !== null) {
                    $afterRelocate($freshBox ?? $record);
                }
            });
    }
}
