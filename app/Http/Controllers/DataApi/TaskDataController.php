<?php

namespace App\Http\Controllers\DataApi;

use App\Models\Task;
use App\Support\DataApiPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Infra\DataApi\Http\Concerns\RespondsWithDataPage;

/**
 * GET /api/data/v1/tasks  (read:tasks) – lọc ngày theo due_at.
 * Thêm: ?due=1 (việc đến hạn: đang mở, hạn ≤ cuối hôm nay, không đang hoãn) · ?status=moi,da_xem · ?assignee=<email>.
 */
class TaskDataController
{
    use RespondsWithDataPage;

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'due' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'max:100'],
            'assignee' => ['nullable', 'email'],
        ]);

        $query = Task::query()->with(['assignees.recipient', 'assigner'])->orderBy('due_at')->orderBy('id');

        if ($request->boolean('due')) {
            $query->open()
                ->where('due_at', '<=', today()->endOfDay())
                ->where(fn (Builder $query) => $query->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now()));
        }
        if ($status = $request->query('status')) {
            $query->whereIn('status', explode(',', $status));
        }
        if ($email = $request->query('assignee')) {
            $email = mb_strtolower($email);
            $query->whereHas('assignees', fn (Builder $query) => $query->where('email', $email)
                ->orWhereHas('recipient', fn (Builder $r) => $r->where('chat_email', $email)));
        }

        return $this->dataPage($request, $query, 'due_at', fn (Task $t) => DataApiPresenter::task($t));
    }
}
