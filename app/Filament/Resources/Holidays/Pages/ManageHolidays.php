<?php

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageHolidays extends ManageRecords
{
    protected static string $resource = HolidayResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Festivos (Colombia)';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Calendario oficial utilizado para el cálculo de 5 días hábiles en salidas de documentos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Registrar Festivo'),
        ];
    }
}
