<?php

namespace App\Filament\Resources\DocumentTypes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DocumentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('trd_code')
                    ->label('Código TRD')
                    ->required()
                    ->maxLength(40)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Ej. TRD-01'),
                TextInput::make('name')
                    ->label('Nombre del tipo documental')
                    ->required()
                    ->maxLength(150)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Ej. Contratos de Prestación de Servicios'),
                Select::make('offices')
                    ->label('Oficinas productoras autorizadas (TRD)')
                    ->relationship('offices', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('retention_years')
                    ->label('Retención referencial (años)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->placeholder('Ej. 10'),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
                Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
