<?php

namespace App\Filament\Resources\DocumentTypes\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('office')
                ->withExists(['boxes', 'documents']))
            ->defaultSort('name', 'asc')
            ->columns([
                CommonColumns::textColumn('trd_code', 'CÓDIGO TRD')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('name', 'TIPO DOCUMENTAL'),
                CommonColumns::textColumn('office.name', 'OFICINA PRODUCTORA'),
                TextColumn::make('retention_years')
                    ->label('RETENCIÓN (AÑOS)')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('ESTADO')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('office_id')
                    ->label('Oficina productora')
                    ->relationship('office', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn ($record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('No hay tipos documentales TRD registrados')
            ->emptyStateDescription('Configura las series y tipos documentales vinculados a cada oficina productora según la TRD.');
    }
}
