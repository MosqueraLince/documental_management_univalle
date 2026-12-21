<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Office;
use App\Models\User;

class OfficePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Office $office): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE);
    }

    public function update(User $user, Office $office): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE);
    }

    public function delete(User $user, Office $office): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE)
            && ! $office->hasDependencies();
    }

    public function restore(User $user, Office $office): bool
    {
        return false;
    }

    public function forceDelete(User $user, Office $office): bool
    {
        return false;
    }
}
