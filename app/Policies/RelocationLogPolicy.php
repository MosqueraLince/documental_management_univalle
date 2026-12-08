<?php

namespace App\Policies;

use App\Models\RelocationLog;
use App\Models\User;

class RelocationLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RelocationLog $relocationLog): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, RelocationLog $relocationLog): bool
    {
        return false;
    }

    public function delete(User $user, RelocationLog $relocationLog): bool
    {
        return false;
    }

    public function restore(User $user, RelocationLog $relocationLog): bool
    {
        return false;
    }

    public function forceDelete(User $user, RelocationLog $relocationLog): bool
    {
        return false;
    }
}
