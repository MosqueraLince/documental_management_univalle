<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Folder;
use App\Models\User;

class FolderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Folder $folder): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE);
    }

    public function update(User $user, Folder $folder): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE);
    }

    public function delete(User $user, Folder $folder): bool
    {
        return $user->hasPermission(PermissionEnum::STRUCTURE_MANAGE)
            && ! $folder->hasDocuments();
    }

    public function restore(User $user, Folder $folder): bool
    {
        return false;
    }

    public function forceDelete(User $user, Folder $folder): bool
    {
        return false;
    }
}
