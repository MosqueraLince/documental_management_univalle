<?php

namespace App\Filament\Resources\Offices\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OfficesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withExists([
                'documentTypes',
                'shelfLevels',
                'boxes',
                'documents',
            ]))
            ->defaultSort('name', 'asc')
            ->columns([
                CommonColumns::textColumn('code', 'CÓDIGO')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('name', 'OFICINA PRODUCTORA'),
                TextColumn::make('is_active')
                    ->label('ESTADO')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->recordActions([
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn ($record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('No hay oficinas productoras registradas')
            ->emptyStateDescription('Registra las dependencias de la universidad antes de configurar tipos documentales TRD o asignar secciones en estanterías.');
    }
}
