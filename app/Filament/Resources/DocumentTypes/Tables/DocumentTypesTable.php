<?php

namespace App\Filament\Resources\DocumentTypes\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Filament\Support\Tables\CommonTableFilters;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentTypesTable
{
    public static function configure(Table $table): Table
    {
        return CommonTableFilters::applyStandardLayout($table, ['md' => 2, 'lg' => 4])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('offices')
                ->withExists(['boxes', 'documents']))
            ->defaultSort('name', 'asc')
            ->columns([
                CommonColumns::textColumn('trd_code', 'CÓDIGO TRD')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('name', 'TIPO DOCUMENTAL'),
                TextColumn::make('offices.name')
                    ->label('OFICINAS AUTORIZADAS')
                    ->badge()
                    ->color('gray')
                    ->wrap(),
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
                SelectFilter::make('offices')
                    ->label('Oficina productora')
                    ->relationship('offices', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn ($record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('No hay tipos documentales registrados')
            ->emptyStateDescription('Configura el catálogo único de series y tipos documentales y asígnales sus oficinas autorizadas según la TRD.');
    }
}
