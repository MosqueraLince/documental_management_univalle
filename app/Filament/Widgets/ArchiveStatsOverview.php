<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Models\DocumentLoan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ArchiveStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalDocuments = Document::query()->count();
        $loanCounts = DocumentLoan::statusCounts();
        $openLoans = $loanCounts['open'];
        $overdueLoans = $loanCounts['overdue'];

        return [
            Stat::make('Total documentos', number_format($totalDocuments))
                ->description('Unidades catalogadas en depósito')
                ->color('gray')
                ->url(DocumentResource::getUrl('index')),
            Stat::make('Salidas activas', number_format($openLoans))
                ->description('Expedientes fuera de bodega')
                ->color('gray')
                ->url(DocumentLoanResource::getUrl('index')),
            Stat::make('Trámites vencidos', number_format($overdueLoans))
                ->description($overdueLoans > 0 ? 'Superaron el plazo de 5 días hábiles' : 'Sin trámites vencidos')
                ->color($overdueLoans > 0 ? 'danger' : 'gray')
                ->url(DocumentLoanResource::getUrl('index')),
        ];
    }
}
