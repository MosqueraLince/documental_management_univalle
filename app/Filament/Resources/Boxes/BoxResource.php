<?php

namespace App\Filament\Resources\Boxes;

use App\Filament\Resources\Boxes\Pages\CreateBox;
use App\Filament\Resources\Boxes\Pages\EditBox;
use App\Filament\Resources\Boxes\Pages\ListBoxes;
use App\Filament\Resources\Boxes\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Boxes\RelationManagers\FoldersRelationManager;
use App\Filament\Resources\Boxes\RelationManagers\RelocationLogsRelationManager;
use App\Filament\Resources\Boxes\Schemas\BoxForm;
use App\Filament\Resources\Boxes\Tables\BoxesTable;
use App\Models\Box;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BoxResource extends Resource
{
    protected static ?string $model = Box::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Estructura Física';

    protected static ?string $navigationLabel = 'Cajas';

    protected static ?string $modelLabel = 'caja';

    protected static ?string $pluralModelLabel = 'cajas';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 3;

    /**
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'label'];
    }

    public static function form(Schema $schema): Schema
    {
        return BoxForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BoxesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            FoldersRelationManager::class,
            DocumentsRelationManager::class,
            RelocationLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBoxes::route('/'),
            'create' => CreateBox::route('/create'),
            'edit' => EditBox::route('/{record}/edit'),
        ];
    }
}
