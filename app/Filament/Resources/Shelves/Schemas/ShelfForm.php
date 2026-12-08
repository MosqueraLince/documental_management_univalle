<?php

namespace App\Filament\Resources\Shelves\Schemas;

use App\Models\Office;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShelfForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Datos de la Estantería')
                    ->columns(3)
                    ->schema([
                        TextInput::make('code')
                            ->label('Código')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('Ej. E1'),
                        TextInput::make('name')
                            ->label('Nombre / Ubicación')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('Ej. Estantería 1 - Ala Norte'),
                        TextInput::make('total_levels')
                            ->label('Cantidad de niveles')
                            ->numeric()
                            ->required()
                            ->default(5)
                            ->minValue(1)
                            ->maxValue(20),
                        Textarea::make('notes')
                            ->label('Notas')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('Niveles (Entrepaños) y Pertenencia por Oficina')
                    ->description('Asigna una oficina propietaria a cada nivel o sección para cumplir la regla de pertenencia física (RN-02).')
                    ->schema([
                        Repeater::make('levels')
                            ->label('Niveles configurados')
                            ->columns(4)
                            ->defaultItems(1)
                            ->addActionLabel('Agregar nivel')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('code')
                                    ->label('Código nivel')
                                    ->required()
                                    ->maxLength(20)
                                    ->placeholder('Ej. N1'),
                                TextInput::make('level_number')
                                    ->label('N° de nivel')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->maxValue(30)
                                    ->default(1),
                                TextInput::make('section_name')
                                    ->label('Nombre de sección')
                                    ->required()
                                    ->maxLength(120)
                                    ->placeholder('Ej. Sección Contabilidad'),
                                Select::make('office_id')
                                    ->label('Oficina propietaria')
                                    ->options(fn (): array => Office::query()
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->nullable()
                                    ->placeholder('Uso mixto / Sin asignar'),
                            ]),
                    ]),
            ]);
    }
}
