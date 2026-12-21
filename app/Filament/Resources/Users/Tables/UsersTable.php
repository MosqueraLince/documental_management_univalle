<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRoleEnum;
use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('USUARIO')
                    ->weight('semibold')
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email'])
                    ->sortable(),
                CommonColumns::badgeColumn('role', 'ROL'),
                TextColumn::make('permissions_summary')
                    ->label('PERMISOS')
                    ->state(function (User $record): string {
                        if ($record->role === UserRoleEnum::ADMIN) {
                            return 'Acceso total';
                        }

                        $count = count($record->permissions ?? []);

                        return $count === 0
                            ? 'Solo consulta'
                            : "{$count} permiso".($count === 1 ? '' : 's').' activo'.($count === 1 ? '' : 's');
                    }),
                TextColumn::make('is_active')
                    ->label('ESTADO')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->sortable(),
            ])
            ->recordActions([
                CommonActions::editRowAction()
                    ->modalHeading('Editar usuario')
                    ->modalSubmitActionLabel('Guardar cambios'),
            ])
            ->emptyStateHeading('No hay usuarios registrados')
            ->emptyStateDescription('Crea cuentas de monitor o asistente y define sus permisos operativos.');
    }
}
