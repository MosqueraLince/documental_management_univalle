<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $document): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::DOCUMENTS_MANAGE);
    }

    public function update(User $user, Document $document): bool
    {
        return $user->hasPermission(PermissionEnum::DOCUMENTS_MANAGE);
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasPermission(PermissionEnum::DOCUMENTS_MANAGE)
            && ! $document->hasOperationalHistory();
    }

    public function restore(User $user, Document $document): bool
    {
        return false;
    }

    public function forceDelete(User $user, Document $document): bool
    {
        return false;
    }
}
