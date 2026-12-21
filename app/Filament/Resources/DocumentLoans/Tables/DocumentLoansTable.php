<?php

namespace App\Filament\Resources\DocumentLoans\Tables;

use App\Enums\PermissionEnum;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\DocumentLoan;
use App\Services\Loans\DocumentLoanService;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentLoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'document.office',
                'document.documentType',
            ]))
            ->defaultSort('due_date', 'asc')
            ->columns([
                TextColumn::make('loan_code')
                    ->label('SALIDA')
                    ->extraAttributes(['class' => 'font-mono tabular-nums'])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document.title')
                    ->label('DOCUMENTO')
                    ->weight('semibold')
                    ->description(fn (DocumentLoan $record): string => "{$record->document?->code} · {$record->document?->office?->name}")
                    ->searchable()
                    ->wrap(),
                TextColumn::make('requester_name')
                    ->label('SOLICITANTE')
                    ->description(fn (DocumentLoan $record): string => "{$record->requester_office} · Planilla {$record->commitment_form_ref}")
                    ->searchable()
                    ->wrap(),
                CommonColumns::dateColumn('loan_date', 'FECHA SALIDA'),
                CommonColumns::dateColumn('due_date', 'FECHA LÍMITE'),
                CommonColumns::badgeColumn('status', 'ESTADO'),
            ])
            ->recordActions([
                Action::make('closeLoan')
                    ->label('Registrar devolución')
                    ->icon('heroicon-m-check-badge')
                    ->color('primary')
                    ->visible(fn (DocumentLoan $record): bool => (auth()->user()?->hasPermission(PermissionEnum::LOANS_MANAGE) ?? false)
                        && ! $record->isClosed())
                    ->modalHeading('Cerrar salida y confirmar copia autenticada')
                    ->modalSubmitActionLabel('Confirmar devolución')
                    ->modalDescription(fn (DocumentLoan $record): string => "Documento: {$record->document?->code} — {$record->document?->title}")
                    ->form([
                        DateTimePicker::make('returned_at')
                            ->label('Fecha y hora de devolución del original')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y H:i'),
                        Checkbox::make('certified_copy_delivered')
                            ->label('Copia autenticada entregada al solicitante')
                            ->accepted()
                            ->required(),
                        Textarea::make('return_notes')
                            ->label('Observaciones de devolución')
                            ->rows(2),
                    ])
                    ->action(function (DocumentLoan $record, array $data): void {
                        app(DocumentLoanService::class)->closeLoan(
                            $record,
                            $data,
                            (int) auth()->id(),
                        );

                        Notification::make()
                            ->success()
                            ->title("Salida {$record->loan_code} cerrada. Documento disponible en bodega.")
                            ->send();
                    }),
            ])
            ->emptyStateHeading('No hay salidas físicas registradas')
            ->emptyStateDescription('Registra una salida física desde aquí o directamente desde el buscador de documentos.');
    }
}
