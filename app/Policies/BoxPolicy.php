<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Box;
use App\Models\User;

class BoxPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Box $box): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE);
    }

    public function update(User $user, Box $box): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE);
    }

    public function delete(User $user, Box $box): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE)
            && ! $box->hasDocuments()
            && ! $box->hasFolders();
    }

    public function restore(User $user, Box $box): bool
    {
        return false;
    }

    public function forceDelete(User $user, Box $box): bool
    {
        return false;
    }
}
