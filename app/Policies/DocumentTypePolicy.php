<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Models\DocumentType;
use App\Models\User;

class DocumentTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DocumentType $documentType): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE);
    }

    public function update(User $user, DocumentType $documentType): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE);
    }

    public function delete(User $user, DocumentType $documentType): bool
    {
        return $user->hasPermission(PermissionEnum::CATALOGS_MANAGE)
            && ! $documentType->hasDependencies();
    }

    public function restore(User $user, DocumentType $documentType): bool
    {
        return false;
    }

    public function forceDelete(User $user, DocumentType $documentType): bool
    {
        return false;
    }
}
