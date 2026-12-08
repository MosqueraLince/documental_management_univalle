<?php

namespace App\Policies;

use App\Models\DocumentLoan;
use App\Models\User;

class DocumentLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DocumentLoan $documentLoan): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, DocumentLoan $documentLoan): bool
    {
        return false;
    }

    public function delete(User $user, DocumentLoan $documentLoan): bool
    {
        return false;
    }

    public function restore(User $user, DocumentLoan $documentLoan): bool
    {
        return false;
    }

    public function forceDelete(User $user, DocumentLoan $documentLoan): bool
    {
        return false;
    }
}
