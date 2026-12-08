<?php

namespace App\Filament\Resources\DocumentLoans;

use App\Filament\Resources\DocumentLoans\Pages\CreateDocumentLoan;
use App\Filament\Resources\DocumentLoans\Pages\ListDocumentLoans;
use App\Filament\Resources\DocumentLoans\Schemas\DocumentLoanForm;
use App\Filament\Resources\DocumentLoans\Tables\DocumentLoansTable;
use App\Models\DocumentLoan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DocumentLoanResource extends Resource
{
    protected static ?string $model = DocumentLoan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Operación Diaria';

    protected static ?string $navigationLabel = 'Salidas y Copias';

    protected static ?string $modelLabel = 'salida física';

    protected static ?string $pluralModelLabel = 'salidas físicas';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $overdueCount = DocumentLoan::query()->overdue()->count();

        return $overdueCount > 0 ? (string) $overdueCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return DocumentLoanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentLoansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocumentLoans::route('/'),
            'create' => CreateDocumentLoan::route('/create'),
        ];
    }
}
