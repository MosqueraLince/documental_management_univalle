<?php

namespace App\Models;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRoleEnum::class,
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? UserRoleEnum::ADMIN) === UserRoleEnum::ADMIN;
    }

    public function hasPermission(PermissionEnum|string $permission): bool
    {
        if (! ($this->is_active ?? true)) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $key = $permission instanceof PermissionEnum ? $permission->value : $permission;

        return in_array($key, $this->permissions ?? [], true);
    }
}
