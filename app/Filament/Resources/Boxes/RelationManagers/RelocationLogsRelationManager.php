<?php

namespace App\Filament\Resources\Boxes\RelationManagers;

use App\Filament\Support\Columns\CommonColumns;
use App\Models\RelocationLog;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RelocationLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'relocationLogs';

    protected static ?string $title = 'Historial de Traslados de la Caja';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'fromShelfLevel.shelf',
                'toShelfLevel.shelf',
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
                    ->label('NIVEL ANTERIOR')
                    ->state(fn (RelocationLog $record): string => "{$record->fromShelfLevel?->shelf?->code} · {$record->fromShelfLevel?->code} · {$record->fromShelfLevel?->section_name}")
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                TextColumn::make('to_location')
                    ->label('NUEVO NIVEL')
                    ->state(fn (RelocationLog $record): string => "{$record->toShelfLevel?->shelf?->code} · {$record->toShelfLevel?->code} · {$record->toShelfLevel?->section_name}")
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('reason', 'MOTIVO')
                    ->wrap(),
                CommonColumns::textColumn('movedBy.name', 'OPERARIO'),
            ])
            ->emptyStateHeading('Sin traslados registrados')
            ->emptyStateDescription('Cuando esta caja se reubique a otro nivel, el movimiento quedará registrado aquí.');
    }
}
