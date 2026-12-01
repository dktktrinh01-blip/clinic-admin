<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('documents.view') || $user->can('documents.manage');
    }

    public function view(User $user, Document $document): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('documents.manage');
    }

    public function update(User $user, Document $document): bool
    {
        return $user->can('documents.manage');
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can('documents.manage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('documents.manage');
    }
}
