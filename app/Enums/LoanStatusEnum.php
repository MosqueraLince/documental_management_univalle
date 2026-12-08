<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum LoanStatusEnum: string implements HasColor, HasIcon, HasLabel
{
    case ACTIVE = 'active';
    case DUE_SOON = 'due_soon';
    case OVERDUE = 'overdue';
    case CLOSED = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::ACTIVE => 'Activo',
            self::DUE_SOON => 'Por vencer',
            self::OVERDUE => 'Vencido',
            self::CLOSED => 'Cerrado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ACTIVE => 'info',
            self::DUE_SOON => 'warning',
            self::OVERDUE => 'danger',
            self::CLOSED => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::ACTIVE => 'heroicon-m-clock',
            self::DUE_SOON => 'heroicon-m-bell-alert',
            self::OVERDUE => 'heroicon-m-exclamation-circle',
            self::CLOSED => 'heroicon-m-check-badge',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
