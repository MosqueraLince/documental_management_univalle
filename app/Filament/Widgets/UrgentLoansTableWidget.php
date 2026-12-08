<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\DocumentLoan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UrgentLoansTableWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Salidas Próximas a Vencer y Vencidas';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                DocumentLoan::query()
                    ->with(['document.office'])
                    ->whereNull('returned_at')
                    ->whereDate('due_date', '<=', today()->addDay()->toDateString())
                    ->orderBy('due_date', 'asc')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('loan_code')
                    ->label('SALIDA')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                TextColumn::make('document.title')
                    ->label('DOCUMENTO')
                    ->weight('semibold')
                    ->description(fn (DocumentLoan $record): string => "{$record->document?->code} · {$record->document?->office?->name}")
                    ->wrap(),
                TextColumn::make('requester_name')
                    ->label('SOLICITANTE')
                    ->description(fn (DocumentLoan $record): string => "{$record->requester_office} · Planilla {$record->commitment_form_ref}"),
                CommonColumns::dateColumn('due_date', 'FECHA LÍMITE'),
                CommonColumns::badgeColumn('status', 'ESTADO'),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('Ver todas las salidas')
                    ->color('gray')
                    ->url(DocumentLoanResource::getUrl('index')),
            ])
            ->emptyStateHeading('Sin novedades en plazos')
            ->emptyStateDescription('No hay salidas próximas a vencer ni trámites vencidos.');
    }
}
