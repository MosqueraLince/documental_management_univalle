<?php

namespace App\Filament\Resources\Boxes\Tables;

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Actions\RelocationActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Filament\Support\Tables\CommonTableFilters;
use App\Models\Box;
use App\Models\Folder;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BoxesTable
{
    public static function configure(Table $table): Table
    {
        return CommonTableFilters::applyStandardLayout($table, ['md' => 2, 'lg' => 4])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with([
                    'shelfLevel.shelf',
                    'office',
                    'documentType',
                ])
                ->withCount('folders')
                ->withExists(['documents', 'folders'])
                ->withMin('documents', 'start_date')
                ->withMax('documents', 'end_date'))
            ->defaultSort('code', 'asc')
            ->columns([
                CommonColumns::textColumn('code', 'CÓDIGO')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::textColumn('label', 'RÓTULO')
                    ->placeholder('—'),
                CommonColumns::textColumn('documentType.name', 'TIPO DOCUMENTAL'),
                CommonColumns::textColumn('office.name', 'OFICINA PRODUCTORA'),
                TextColumn::make('folders_count')
                    ->label('CARPETAS')
                    ->formatStateUsing(fn (int $state): string => "{$state} / ".Folder::MAX_FOLDERS_PER_BOX)
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(),
                TextColumn::make('date_range')
                    ->label('FECHAS')
                    ->state(function (Box $record): string {
                        $min = $record->documents_min_start_date;
                        $max = $record->documents_max_end_date;

                        if ($min === null && $max === null) {
                            return '—';
                        }

                        $start = Carbon::parse($min ?? $max);
                        $end = Carbon::parse($max ?? $min);

                        return $start->isSameDay($end)
                            ? $start->format('d/m/Y')
                            : "{$start->format('d/m/Y')} – {$end->format('d/m/Y')}";
                    })
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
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
