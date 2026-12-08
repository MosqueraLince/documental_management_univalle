<?php

namespace App\Policies;

use App\Models\Shelf;
use App\Models\User;

class ShelfPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Shelf $shelf): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Shelf $shelf): bool
    {
        return true;
    }

    public function delete(User $user, Shelf $shelf): bool
    {
        return ! $shelf->hasAssignedItems();
    }

    public function restore(User $user, Shelf $shelf): bool
    {
        return false;
    }

    public function forceDelete(User $user, Shelf $shelf): bool
    {
        return false;
    }
}
