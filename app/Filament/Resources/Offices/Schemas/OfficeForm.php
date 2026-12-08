<?php

namespace App\Filament\Resources\Offices\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OfficeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Ej. OF-CONT'),
                TextInput::make('name')
                    ->label('Nombre de la oficina')
                    ->required()
                    ->maxLength(150)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Ej. Contabilidad y Tesorería'),
                Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->columnSpanFull()
                    ->placeholder('Opcional: funciones o alcance documental de la dependencia.'),
                Toggle::make('is_active')
                    ->label('Activa')
                    ->default(true),
            ]);
    }
}
