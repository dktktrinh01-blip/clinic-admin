<?php

namespace App\Policies;

use App\Models\User;

/** Người nhận tin & nhóm: quyền recipients.manage (Chủ luôn có). Khai đủ hàm vì Filament coi thiếu hàm = cho phép. */
class RecipientManagePolicy
{
    private function ok(User $user): bool
    {
        return $user->can('recipients.manage');
    }

    public function viewAny(User $user): bool
    {
        return $this->ok($user);
    }

    public function view(User $user, mixed $record): bool
    {
        return $this->ok($user);
    }

    public function create(User $user): bool
    {
        return $this->ok($user);
    }

    public function update(User $user, mixed $record): bool
    {
        return $this->ok($user);
    }

    public function delete(User $user, mixed $record): bool
    {
        return $this->ok($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->ok($user);
    }
}
