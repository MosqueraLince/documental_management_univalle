<?php

namespace App\Filament\Resources\DocumentLoans\Pages;

use App\Enums\LoanStatusEnum;
use App\Enums\PermissionEnum;
use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Filament\Support\Actions\CommonActions;
use App\Models\DocumentLoan;
use App\Models\Office;
use App\Services\Loans\LoanReportService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListDocumentLoans extends ListRecords
{
    protected static string $resource = DocumentLoanResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Salidas';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Planillas de compromiso, vencimientos a 5 días hábiles, copias autenticadas e informes.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportReport')
                ->label('Exportar informe')
                ->icon('heroicon-m-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->hasPermission(PermissionEnum::LOANS_EXPORT) ?? false)
                ->modalHeading('Exportar informe de salidas físicas')
                ->modalSubmitActionLabel('Exportar informe')
                ->modalDescription('Genera el soporte de control interno en PDF institucional o Excel (.xlsx).')
                ->form([
                    DatePicker::make('date_from')
                        ->label('Desde (fecha de salida)')
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    DatePicker::make('date_until')
                        ->label('Hasta (fecha de salida)')
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    Select::make('office_id')
                        ->label('Oficina productora')
                        ->options(fn (): array => Office::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->placeholder('Todas las oficinas'),
                    Select::make('status')
                        ->label('Estado del trámite')
                        ->options(LoanStatusEnum::class)
                        ->placeholder('Todos los estados'),
                    Radio::make('format')
                        ->label('Formato de descarga')
                        ->options([
                            'pdf' => 'PDF Institucional',
                            'xlsx' => 'Excel (.xlsx)',
                        ])
                        ->inline()
                        ->default('pdf')
                        ->required(),
                ])
                ->action(function (array $data) {
                    $service = app(LoanReportService::class);

                    return ($data['format'] ?? 'pdf') === 'xlsx'
                        ? $service->exportExcel($data)
                        : $service->exportPdf($data);
                }),
            CommonActions::createHeaderAction('Nueva salida'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $counts = DocumentLoan::statusCounts();
        $overdueCount = $counts['overdue'];
        $dueSoonCount = $counts['due_soon'];
        $activeCount = $counts['active'];
        $closedCount = $counts['closed'];

        return [
            'all' => Tab::make('Todas'),
            'active' => Tab::make('Activas')
                ->badge($activeCount)
                ->badgeColor($activeCount > 0 ? 'info' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->activeOnly()),
            'due_soon' => Tab::make('Próximas a vencer')
                ->badge($dueSoonCount)
                ->badgeColor($dueSoonCount > 0 ? 'warning' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->dueSoon()),
            'overdue' => Tab::make('Vencidas')
                ->badge($overdueCount)
                ->badgeColor($overdueCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->overdue()),
            'closed' => Tab::make('Cerradas')
                ->badge($closedCount)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->closed()),
        ];
    }
}
