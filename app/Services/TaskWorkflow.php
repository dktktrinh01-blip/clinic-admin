<?php

namespace App\Services;

use App\Enums\TaskKind;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Một chỗ đổi trạng thái việc (giao diện + Data API) → luôn ghi task_logs.
 * $via: 'app' | 'api:<bên gọi>' | 'he-thong'.
 */
class TaskWorkflow
{
    public function __construct(private WebPush $push) {}

    /** @param list<int> $assigneeIds */
    public function create(array $data, array $assigneeIds, ?User $by, string $via = 'app'): Task
    {
        $task = DB::transaction(function () use ($data, $assigneeIds, $by, $via): Task {
            $task = Task::create($data + ['assigned_by' => $by?->getKey()]);
            $task->assignees()->sync($assigneeIds);
            $this->log($task, 'tao', null, $task->status, $by, $via);

            return $task;
        });
        $this->notifyAssignees($task, 'Việc mới');

        return $task;
    }

    /** Sau khi form Filament lưu việc mới (assignees do relationship tự sync). */
    public function created(Task $task, ?User $by): void
    {
        $this->log($task, 'tao', null, $task->status, $by, 'app');
        $this->notifyAssignees($task, 'Việc mới');
    }

    /** Người nhận báo đã xem: Mới → Đã xem (trạng thái khác giữ nguyên, vẫn ghi nhật ký). */
    public function ack(Task $task, ?User $by, string $via = 'app'): Task
    {
        $this->ensureOpen($task);
        $to = $task->status === TaskStatus::Moi ? TaskStatus::DaXem : $task->status;

        return $this->move($task, 'ack', $to, $by, $via);
    }

    /** Xong; việc định kỳ → tạo lần kế tiếp (cùng người nhận). */
    public function done(Task $task, ?User $by, string $via = 'app', ?string $note = null): Task
    {
        $this->ensureOpen($task);

        return DB::transaction(function () use ($task, $by, $via, $note): Task {
            $task->completed_at = now();
            $this->move($task, 'done', TaskStatus::Xong, $by, $via, $note);

            if ($task->kind === TaskKind::DinhKy && $task->recurrence && $task->due_at) {
                $next = $task->replicate(['status', 'completed_at', 'snoozed_until', 'parent_id']);
                $next->status = TaskStatus::Moi;
                $next->due_at = $task->recurrence->next($task->due_at);
                $next->parent_id = $task->getKey();
                $next->save();
                $next->assignees()->sync($task->assignees()->pluck('users.id'));
                $this->log($next, 'tao', null, TaskStatus::Moi, null, 'he-thong', 'Lặp lại từ '.$task->code());
            }

            return $task;
        });
    }

    public function snooze(Task $task, CarbonInterface $until, ?User $by, string $via = 'app', ?string $note = null): Task
    {
        $this->ensureOpen($task);
        $task->snoozed_until = $until;

        return $this->move($task, 'snooze', $task->status, $by, $via, $note ?? 'Hoãn nhắc tới '.$until->format('d/m/Y H:i'));
    }

    /** Đổi trạng thái tự do từ giao diện (người nhận / người quản lý). */
    public function setStatus(Task $task, TaskStatus $to, ?User $by, string $via = 'app'): Task
    {
        if ($to === TaskStatus::Xong) {
            return $this->done($task, $by, $via);
        }

        return $this->move($task, 'doi_trang_thai', $to, $by, $via);
    }

    private function move(Task $task, string $action, TaskStatus $to, ?User $by, string $via, ?string $note = null): Task
    {
        $from = $task->status;
        $task->status = $to;
        $task->save();
        $this->log($task, $action, $from, $to, $by, $via, $note);

        return $task;
    }

    private function ensureOpen(Task $task): void
    {
        if (! $task->status->isOpen()) {
            throw new DomainException('Việc '.$task->code().' đã '.$task->status->getLabel().' – không đổi được.');
        }
    }

    private function log(Task $task, string $action, ?TaskStatus $from, ?TaskStatus $to, ?User $by, string $via, ?string $note = null): void
    {
        $task->logs()->create([
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'user_id' => $by?->getKey(),
            'via' => $via,
            'note' => $note,
        ]);
    }

    private function notifyAssignees(Task $task, string $title): void
    {
        $this->push->sendToUsers(
            $task->assignees()->get(),
            $title.': '.$task->code(),
            $task->title,
            url('/admin/tasks/'.$task->getKey()),
        );
    }
}
