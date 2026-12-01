<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // danh sách đã lọc theo Task::visibleTo
    }

    public function view(User $user, Task $task): bool
    {
        return $user->can('tasks.view_all') || $task->assigned_by === $user->id || $task->isAssignedTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can('tasks.manage');
    }

    public function update(User $user, Task $task): bool
    {
        return $user->can('tasks.manage');
    }

    /** Người nhận tự báo đã xem / đang làm / xong. */
    public function changeStatus(User $user, Task $task): bool
    {
        return $user->can('tasks.manage') || $task->isAssignedTo($user);
    }

    public function delete(User $user, Task $task): bool
    {
        return false; // không xoá – huỷ bằng trạng thái (giữ nhật ký)
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
