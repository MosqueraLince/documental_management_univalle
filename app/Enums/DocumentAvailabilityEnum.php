<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum DocumentAvailabilityEnum: string implements HasColor, HasIcon, HasLabel
{
    case IN_ARCHIVE = 'in_archive';
    case ON_LOAN = 'on_loan';
    case LOST = 'lost';

    public function getLabel(): string
    {
        return match ($this) {
            self::IN_ARCHIVE => 'En bodega',
            self::ON_LOAN => 'En salida',
            self::LOST => 'Extraviado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::IN_ARCHIVE => 'gray',
            self::ON_LOAN => 'warning',
            self::LOST => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::IN_ARCHIVE => 'heroicon-m-archive-box',
            self::ON_LOAN => 'heroicon-m-arrow-up-right',
            self::LOST => 'heroicon-m-no-symbol',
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
