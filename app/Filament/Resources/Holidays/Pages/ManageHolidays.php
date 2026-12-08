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
        return 'Días no Hábiles y Festivos';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Los festivos nacionales de Colombia se calculan automáticamente con Yasumi; aquí puedes consultarlos o agregar días no hábiles institucionales.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Nuevo'),
        ];
    }
}
