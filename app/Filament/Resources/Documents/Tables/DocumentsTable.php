<?php

namespace App\Filament\Resources\Documents\Tables;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Enums\PermissionEnum;
use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Actions\RelocationActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\Document;
use App\Services\Loans\BusinessDayCalculator;
use App\Services\Loans\DocumentLoanService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with([
                    'office',
                    'documentType',
                    'box.shelfLevel.shelf',
                    'folder',
                    'shelfLevel.shelf',
                    'activeLoan',
                ])
                ->withExists(['relocationLogs', 'loans']))
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Buscar por nombre, asunto, código o palabra clave...')
            ->searchUsing(function (Builder $query, string $search): void {
                $query->searchByQuery($search);
            })
            ->columns([
                TextColumn::make('title')
                    ->label('DOCUMENTO')
                    ->weight('semibold')
                    ->description(fn (Document $record): string => $record->code)
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->searchable(['title', 'code'])
                    ->sortable()
                    ->wrap(),
                TextColumn::make('date_range_label')
                    ->label('FECHAS')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('start_date', $direction)),
                TextColumn::make('documentType.name')
                    ->label('OFICINA / TIPO')
                    ->description(fn (Document $record): string => $record->office->name)
                    ->wrap(),
                CommonColumns::topographicLocationColumn(),
                CommonColumns::badgeColumn('condition', 'ESTADO FÍSICO'),
                CommonColumns::badgeColumn('availability', 'DISPONIBILIDAD')
                    ->description(function (Document $record): ?string {
                        if ($record->availability !== DocumentAvailabilityEnum::ON_LOAN || ! $record->activeLoan) {
                            return null;
                        }

                        return "{$record->activeLoan->requester_name} · Límite {$record->activeLoan->due_date->format('d/m/Y')}";
                    })
                    ->tooltip(function (Document $record): ?string {
                        if ($record->availability !== DocumentAvailabilityEnum::ON_LOAN || ! $record->activeLoan) {
                            return null;
                        }

                        return "En poder de: {$record->activeLoan->requester_name} ({$record->activeLoan->requester_office}) · Límite: {$record->activeLoan->due_date->format('d/m/Y')}";
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(['md' => 3, 'xl' => 6])
            ->deferFilters()
            ->filters([
                Filter::make('document_date')
                    ->label('Fechas del documento')
                    ->columns(2)
                    ->columnSpan(2)
                    ->form([
                        DatePicker::make('from')
                            ->label('Desde')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('until')
                            ->label('Hasta')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, string $date): Builder => $q->whereDate('end_date', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, string $date): Builder => $q->whereDate('start_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['from'] ?? null) {
                            $indicators['from'] = 'Desde: '.Carbon::parse($data['from'])->format('d/m/Y');
                        }

                        if ($data['until'] ?? null) {
                            $indicators['until'] = 'Hasta: '.Carbon::parse($data['until'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),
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
                SelectFilter::make('availability')
                    ->label('Disponibilidad')
                    ->options(DocumentAvailabilityEnum::class),
                SelectFilter::make('condition')
                    ->label('Estado físico')
                    ->options(DocumentConditionEnum::class),
            ])
            ->recordActions([
                Action::make('registerLoan')
                    ->label('Registrar salida')
                    ->icon('heroicon-m-arrow-right-start-on-rectangle')
                    ->color('gray')
                    ->visible(fn (Document $record): bool => (auth()->user()?->hasPermission(PermissionEnum::LOANS_MANAGE) ?? false)
                        && $record->availability === DocumentAvailabilityEnum::IN_ARCHIVE
                        && $record->condition !== DocumentConditionEnum::LOST)
                    ->modalHeading('Registrar salida física')
                    ->modalSubmitActionLabel('Registrar salida')
                    ->modalDescription(fn (Document $record): string => "{$record->code} — {$record->title}")
                    ->form([
                        TextInput::make('requester_name')
                            ->label('Nombre del solicitante')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('requester_office')
                            ->label('Dependencia / Oficina solicitante')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('commitment_form_ref')
                            ->label('Referencia planilla de compromiso')
                            ->required()
                            ->maxLength(80),
                        DatePicker::make('loan_date')
                            ->label('Fecha de salida')
                            ->default(today())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            ->helperText(function (Get $get): string {
                                $loanDate = $get('loan_date') ?? today();
                                $due = app(BusinessDayCalculator::class)->addBusinessDays($loanDate, 5);

                                return "Fecha límite calculada (5 días hábiles): {$due->format('d/m/Y')}";
                            }),
                        Textarea::make('loan_notes')
                            ->label('Observaciones')
                            ->rows(2),
                    ])
                    ->action(function (Document $record, array $data): void {
                        $loan = app(DocumentLoanService::class)->registerLoan([
                            ...$data,
                            'document_id' => $record->id,
                        ], (int) auth()->id());

                        Notification::make()
                            ->success()
                            ->title("Salida {$loan->loan_code} registrada. Fecha límite: {$loan->due_date->format('d/m/Y')}.")
                            ->send();
                    }),
                RelocationActions::relocateDocument(),
                CommonActions::editRowAction(),
                CommonActions::deleteRowAction()
                    ->visible(fn (Document $record): bool => auth()->user()?->can('delete', $record) ?? false),
            ])
            ->emptyStateHeading('No se encontraron documentos con estos criterios')
            ->emptyStateDescription('Registra documentos en caja o material suelto, o limpia los filtros de búsqueda.');
    }
}
