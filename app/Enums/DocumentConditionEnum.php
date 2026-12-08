<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum DocumentConditionEnum: string implements HasColor, HasIcon, HasLabel
{
    case GOOD = 'good';
    case FAIR = 'fair';
    case DAMAGED = 'damaged';
    case RESTORATION = 'restoration';
    case LOST = 'lost';

    public function getLabel(): string
    {
        return match ($this) {
            self::GOOD => 'Bueno',
            self::FAIR => 'Regular',
            self::DAMAGED => 'Deteriorado',
            self::RESTORATION => 'En restauración',
            self::LOST => 'Extraviado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::GOOD => 'gray',
            self::FAIR => 'info',
            self::DAMAGED => 'warning',
            self::RESTORATION => 'gray',
            self::LOST => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::GOOD => 'heroicon-m-check-circle',
            self::FAIR => 'heroicon-m-minus-circle',
            self::DAMAGED => 'heroicon-m-exclamation-triangle',
            self::RESTORATION => 'heroicon-m-wrench-screwdriver',
            self::LOST => 'heroicon-m-x-circle',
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
