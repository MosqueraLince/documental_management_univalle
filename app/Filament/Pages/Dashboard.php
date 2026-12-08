<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Filament\Resources\Documents\DocumentResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    public function getTitle(): string|Htmlable
    {
        return 'Escritorio Operativo';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Resumen del inventario físico y seguimiento de salidas próximas a vencer o vencidas.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('goToLoans')
                ->label('Nueva salida')
                ->icon('heroicon-m-arrow-right-start-on-rectangle')
                ->color('gray')
                ->url(DocumentLoanResource::getUrl('create')),
            Action::make('goToSearch')
                ->label('Ir al buscador')
                ->icon('heroicon-m-magnifying-glass')
                ->color('primary')
                ->url(DocumentResource::getUrl('index')),
        ];
    }
}
