<?php

namespace App\Filament\Resources\Boxes\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Actions\RelocationActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\Box;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BoxesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with([
                    'shelfLevel.shelf',
                    'office',
                    'documentType',
                ])
                ->withExists('documents'))
            ->defaultSort('code', 'asc')
            ->columns([
                CommonColumns::textColumn('code', 'CÓDIGO')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('label', 'RÓTULO')
                    ->placeholder('—'),
                CommonColumns::textColumn('documentType.name', 'TIPO DOCUMENTAL'),
                CommonColumns::textColumn('office.name', 'OFICINA PRODUCTORA'),
                CommonColumns::topographicLocationColumn(),
            ])
            ->filters([
                SelectFilter::make('office_id')
                    ->label('Oficina productora')
                    ->relationship('office', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('document_type_id')
                    ->label('Tipo documental')
                    ->relationship('documentType', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                RelocationActions::relocateBox(),
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn (Box $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('No hay cajas físicas registradas')
            ->emptyStateDescription('Registra cajas homogéneas asociadas a un único tipo documental y ubicadas en un nivel permitido para su oficina.');
    }
}
