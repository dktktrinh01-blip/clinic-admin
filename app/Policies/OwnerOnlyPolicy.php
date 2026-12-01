<?php

namespace App\Policies;

use App\Models\User;

/**
 * Tài khoản / vai trò / (sau này) lương & hồ sơ nhân sự: CHỈ CHỦ. Chủ qua Gate::before; người khác luôn bị từ chối.
 * Khai đủ từng hàm: Filament coi hàm policy không tồn tại = cho phép.
 */
class OwnerOnlyPolicy
{
    public function before(User $user): bool
    {
        return $user->isOwner();
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, mixed $record): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, mixed $record): bool
    {
        return false;
    }

    public function delete(User $user, mixed $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, mixed $record): bool
    {
        return false;
    }

    public function forceDelete(User $user, mixed $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, mixed $record): bool
    {
        return false;
    }
}
