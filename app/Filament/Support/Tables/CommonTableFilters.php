<?php

namespace App\Filament\Support\Tables;

use Filament\Actions\Action;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\FiltersResetActionPosition;
use Filament\Tables\Table;

class CommonTableFilters
{
    /**
     * Apply the unified search + collapsible instant-apply AboveContent filter layout across all filterable tables.
     *
     * @param  array<string, int>|int  $columns
     */
    public static function applyStandardLayout(Table $table, array|int $columns): Table
    {
        return $table
            ->filtersLayout(FiltersLayout::AboveContentCollapsible)
            ->filtersTriggerAction(fn (Action $action): Action => $action
                ->button()
                ->label('Filtros')
                ->icon('heroicon-m-adjustments-horizontal')
                ->color('gray'))
            ->filtersResetActionPosition(FiltersResetActionPosition::Footer)
            ->filtersResetAction(fn (Action $action): Action => $action->label('Resetear los filtros'))
            ->filtersFormColumns($columns)
            ->deferFilters(false);
    }
}
