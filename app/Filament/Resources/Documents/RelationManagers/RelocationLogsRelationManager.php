<?php

namespace App\Filament\Resources\Documents\RelationManagers;

use App\Filament\Support\Columns\CommonColumns;
use App\Models\RelocationLog;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RelocationLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'relocationLogs';

    protected static ?string $title = 'Historial de reubicaciones';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'fromShelfLevel.shelf',
                'toShelfLevel.shelf',
                'fromBox',
                'fromFolder',
                'toBox',
                'toFolder',
                'movedBy',
            ]))
            ->defaultSort('moved_at', 'desc')
            ->columns([
                TextColumn::make('moved_at')
                    ->label('FECHA TRASLADO')
                    ->dateTime('d/m/Y H:i')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(),
                TextColumn::make('from_location')
                    ->label('UBICACIÓN ANTERIOR')
                    ->state(function (RelocationLog $record): string {
                        $base = "{$record->fromShelfLevel?->shelf?->code} · {$record->fromShelfLevel?->code}";

                        if ($record->fromBox) {
                            $folder = $record->fromFolder ? " · Carpeta {$record->fromFolder->folder_number}" : '';

                            return "{$base} · Caja {$record->fromBox->code}{$folder}";
                        }

                        return "{$base} · Material suelto";
                    })
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                TextColumn::make('to_location')
                    ->label('NUEVA UBICACIÓN')
                    ->state(function (RelocationLog $record): string {
                        $base = "{$record->toShelfLevel?->shelf?->code} · {$record->toShelfLevel?->code}";

                        if ($record->toBox) {
                            $folder = $record->toFolder ? " · Carpeta {$record->toFolder->folder_number}" : '';

                            return "{$base} · Caja {$record->toBox->code}{$folder}";
                        }

                        return "{$base} · Material suelto";
                    })
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('reason', 'MOTIVO')
                    ->wrap(),
                CommonColumns::textColumn('movedBy.name', 'OPERARIO'),
            ])
            ->emptyStateHeading('Sin reubicaciones registradas')
            ->emptyStateDescription('Cuando se traslade este registro, aquí quedará la trazabilidad inmutable.');
    }
}
