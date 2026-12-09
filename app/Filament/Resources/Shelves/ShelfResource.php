<?php

namespace App\Filament\Resources\Shelves;

use App\Filament\Resources\Shelves\Pages\CreateShelf;
use App\Filament\Resources\Shelves\Pages\EditShelf;
use App\Filament\Resources\Shelves\Pages\ListShelves;
use App\Filament\Resources\Shelves\Schemas\ShelfForm;
use App\Filament\Resources\Shelves\Tables\ShelvesTable;
use App\Models\Shelf;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShelfResource extends Resource
{
    protected static ?string $model = Shelf::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Estructura Física';

    protected static ?string $navigationLabel = 'Estanterías';

    protected static ?string $modelLabel = 'estantería';

    protected static ?string $pluralModelLabel = 'estanterías';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 4;

    /**
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name'];
    }

    public static function form(Schema $schema): Schema
    {
        return ShelfForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShelvesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShelves::route('/'),
            'create' => CreateShelf::route('/create'),
            'edit' => EditShelf::route('/{record}/edit'),
        ];
    }
}
