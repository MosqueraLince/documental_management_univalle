<?php

namespace App\Filament\Support\Columns;

use Filament\Tables\Columns\TextColumn;

class CommonColumns
{
    public static function badgeColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label(mb_strtoupper($label))
            ->badge()
            ->sortable();
    }

    public static function dateColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label(mb_strtoupper($label))
            ->date('d/m/Y')
            ->extraAttributes(['class' => 'font-mono tabular-nums'])
            ->sortable();
    }

    public static function textColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label(mb_strtoupper($label))
            ->searchable()
            ->sortable();
    }

    public static function topographicLocationColumn(
        string $name = 'topographic_location',
        string $label = 'UBICACIÓN TOPOGRÁFICA',
    ): TextColumn {
        return TextColumn::make($name)
            ->label(mb_strtoupper($label))
            ->extraAttributes(['class' => 'font-mono tabular-nums'])
            ->wrap();
    }
}
