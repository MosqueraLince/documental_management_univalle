<?php

namespace App\Filament\Resources\DocumentTypes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class DocumentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('office_id')
                    ->label('Oficina productora')
                    ->relationship('office', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('trd_code')
                    ->label('Código TRD')
                    ->required()
                    ->maxLength(40)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('office_id', $get('office_id')),
                    )
                    ->placeholder('Ej. TRD-120.04'),
                TextInput::make('name')
                    ->label('Nombre del tipo documental')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Ej. Contratos de Prestación de Servicios'),
                TextInput::make('retention_years')
                    ->label('Retención referencial (años)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->placeholder('Ej. 10'),
                Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
