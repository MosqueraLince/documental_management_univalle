<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\Actions\CommonActions;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Usuarios';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Gestiona cuentas de monitores/asistentes y sus permisos operativos.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CommonActions::createHeaderAction('Nuevo usuario')
                ->modalHeading('Crear usuario')
                ->modalSubmitActionLabel('Crear usuario'),
        ];
    }
}
