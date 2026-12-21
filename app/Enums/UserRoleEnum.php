<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum UserRoleEnum: string implements HasColor, HasIcon, HasLabel
{
    case ADMIN = 'admin';
    case ASSISTANT = 'assistant';

    public function getLabel(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::ASSISTANT => 'Monitor / Asistente',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ADMIN => 'primary',
            self::ASSISTANT => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::ADMIN => 'heroicon-m-shield-check',
            self::ASSISTANT => 'heroicon-m-user',
        };
    }
}
