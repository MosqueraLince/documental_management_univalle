<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PermissionEnum: string implements HasLabel
{
    case DOCUMENTS_MANAGE = 'documents.manage';
    case DOCUMENTS_RELOCATE = 'documents.relocate';
    case LOANS_MANAGE = 'loans.manage';
    case LOANS_EXPORT = 'loans.export';
    case STRUCTURE_MANAGE = 'structure.manage';
    case CATALOGS_MANAGE = 'catalogs.manage';

    public function getLabel(): string
    {
        return match ($this) {
            self::DOCUMENTS_MANAGE => 'Registrar y editar documentos',
            self::DOCUMENTS_RELOCATE => 'Reubicar documentos y cajas',
            self::LOANS_MANAGE => 'Registrar salidas y devoluciones',
            self::LOANS_EXPORT => 'Exportar informes de salidas (PDF / Excel)',
            self::STRUCTURE_MANAGE => 'Gestionar cajas, carpetas y estanterías',
            self::CATALOGS_MANAGE => 'Gestionar oficinas y tipos documentales (TRD)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
