<?php

namespace App\Filament\Resources\Shelves\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\Shelf;
use App\Services\Archive\ShelfService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ShelvesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['levels.office'])
                ->withExists([
                    'levels as occupied_levels_exists' => fn (Builder $q): Builder => $q
                        ->whereHas('boxes')
                        ->orWhereHas('documents'),
                ]))
            ->defaultSort('code', 'asc')
            ->columns([
                CommonColumns::textColumn('code', 'CÓDIGO')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('name', 'ESTANTERÍA'),
                TextColumn::make('levels_count')
                    ->label('NIVELES')
                    ->counts('levels')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(),
                TextColumn::make('offices_summary')
                    ->label('OFICINAS ASIGNADAS')
                    ->state(function (Shelf $record): string {
                        $offices = $record->levels
                            ->pluck('office.name')
                            ->filter()
                            ->unique()
                            ->values()
                            ->all();

                        return count($offices) > 0 ? implode(', ', $offices) : 'Sin asignar';
                    })
                    ->wrap(),
            ])
            ->recordActions([
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn (Shelf $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->using(fn (Shelf $record) => app(ShelfService::class)->delete($record)),
            ])
            ->emptyStateHeading('No hay estanterías registradas')
            ->emptyStateDescription('Configura las estanterías físicas del cuarto de archivo y sus niveles con oficinas asignadas.');
    }
}
