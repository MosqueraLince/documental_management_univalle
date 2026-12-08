<?php

namespace App\Filament\Resources\Holidays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('holiday_date')
                    ->label('Fecha del festivo')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->native(false)
                    ->displayFormat('d/m/Y'),
                TextInput::make('name')
                    ->label('Nombre del festivo')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Ej. Independencia de Cartagena'),
            ]);
    }
}
