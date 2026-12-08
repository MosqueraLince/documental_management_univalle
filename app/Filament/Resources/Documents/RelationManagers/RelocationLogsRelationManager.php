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

    protected static ?string $title = 'Historial de Reubicaciones (Inmutable)';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'fromShelfLevel.shelf',
                'toShelfLevel.shelf',
                'fromBox',
                'toBox',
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

                        return $record->fromBox ? "{$base} · Caja {$record->fromBox->code}" : "{$base} · Suelto";
                    })
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                TextColumn::make('to_location')
                    ->label('NUEVA UBICACIÓN')
                    ->state(function (RelocationLog $record): string {
                        $base = "{$record->toShelfLevel?->shelf?->code} · {$record->toShelfLevel?->code}";

                        return $record->toBox ? "{$base} · Caja {$record->toBox->code}" : "{$base} · Suelto";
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
