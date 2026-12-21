<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nombre completo')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Correo de ingreso')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Contraseña')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(6)
                    ->helperText(fn (string $operation): ?string => $operation === 'edit'
                        ? 'Déjalo vacío para mantener la contraseña actual.'
                        : null),
                Select::make('role')
                    ->label('Rol')
                    ->options(UserRoleEnum::class)
                    ->default(UserRoleEnum::ASSISTANT->value)
                    ->live()
                    ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                    ->dehydrated(fn (?User $record): bool => $record === null || $record->id !== auth()->id())
                    ->helperText(fn (?User $record): ?string => $record !== null && $record->id === auth()->id()
                        ? 'No puedes cambiar tu propio rol.'
                        : null)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Acceso activo')
                    ->default(true)
                    ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                    ->dehydrated(fn (?User $record): bool => $record === null || $record->id !== auth()->id())
                    ->helperText('Desactívalo para revocar el ingreso sin perder su historial.')
                    ->columnSpanFull(),
                CheckboxList::make('permissions')
                    ->label('Permisos del monitor / asistente')
                    ->options(PermissionEnum::options())
                    ->columns(2)
                    ->visible(function (Get $get): bool {
                        $role = $get('role');
                        $value = $role instanceof UserRoleEnum ? $role->value : $role;

                        return $value === UserRoleEnum::ASSISTANT->value;
                    })
                    ->helperText('La consulta y búsqueda del inventario siempre están habilitadas para usuarios activos.')
                    ->columnSpanFull(),
            ]);
    }
}
