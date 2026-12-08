<?php

namespace App\Filament\Support\Actions;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;

class CommonActions
{
    public static function createHeaderAction(
        string $label = 'Crear',
        string $icon = 'heroicon-m-plus',
    ): CreateAction {
        return CreateAction::make()
            ->label($label)
            ->icon($icon);
    }

    public static function editRowAction(string $label = 'Editar'): EditAction
    {
        return EditAction::make()
            ->label($label)
            ->icon('heroicon-m-pencil-square');
    }

    public static function deleteRowAction(string $label = 'Eliminar'): DeleteAction
    {
        return DeleteAction::make()
            ->label($label)
            ->icon('heroicon-m-trash');
    }
}
