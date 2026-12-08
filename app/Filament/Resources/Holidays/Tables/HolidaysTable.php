<?php

namespace App\Filament\Resources\Holidays\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use Filament\Tables\Table;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('holiday_date', 'asc')
            ->columns([
                CommonColumns::dateColumn('holiday_date', 'FECHA'),
                CommonColumns::textColumn('name', 'FESTIVO'),
            ])
            ->recordActions([
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction(),
            ])
            ->emptyStateHeading('No hay festivos registrados')
            ->emptyStateDescription('Registra los días festivos oficiales para que el cálculo de 5 días hábiles sea exacto.');
    }
}
