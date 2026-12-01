<?php

namespace App\Http\Controllers\DataApi;

use App\Models\Recipient;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use App\Support\DataApiPresenter;
use App\Support\Roles;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/data/v1/commands/tasks.ack | tasks.done | tasks.snooze  (write:<lệnh>)
 * Thân: {"task_id": 12 | "code": "VIEC-00012", "by": "<email người bấm – BẮT BUỘC>", "note": "…"}
 * snooze thêm: "until": "2026-12-02T08:00:00+07:00" hoặc "minutes": 60.
 * `by` (email đăng nhập hoặc chat_email người nhận tin) phải là người nhận của việc, người giao, hoặc Chủ (ADR-001 bổ sung 01/12).
 * Trả {"data": <việc>}; 403 not_assignee; 404 không thấy việc; 409 việc đã xong/huỷ; 422 thân sai / thiếu `by`.
 */
class TaskCommandController
{
    public function __construct(private TaskWorkflow $flow) {}

    /** Chặn người này thao tác việc người kia: chỉ người nhận, người giao hoặc Chủ. */
    public static function mayAct(?User $by, Task $task): bool
    {
        return $by !== null && $by->is_active !== false
            && ($task->isAssignedTo($by) || $task->assigned_by === $by->getKey() || $by->hasRole(Roles::CHU));
    }

    public function ack(Request $request): JsonResponse
    {
        return $this->run($request, [], fn (Task $t, User $by, string $via, array $d) => $this->flow->ack($t, $by, $via));
    }

    public function done(Request $request): JsonResponse
    {
        return $this->run($request, [], fn (Task $t, User $by, string $via, array $d) => $this->flow->done($t, $by, $via, $d['note'] ?? null));
    }

    public function snooze(Request $request): JsonResponse
    {
        $rules = [
            'until' => ['required_without:minutes', 'nullable', 'date', 'after:now'],
            'minutes' => ['required_without:until', 'nullable', 'integer', 'min:1', 'max:43200'],
        ];

        return $this->run($request, $rules, function (Task $t, User $by, string $via, array $d) {
            $until = ! empty($d['until']) ? CarbonImmutable::parse($d['until'])->setTimezone(config('app.timezone'))
                : now()->addMinutes((int) $d['minutes']);

            return $this->flow->snooze($t, $until, $by, $via, $d['note'] ?? null);
        });
    }

    private function run(Request $request, array $extraRules, callable $action): JsonResponse
    {
        $data = $request->validate([
            'task_id' => ['required_without:code', 'nullable', 'integer'],
            'code' => ['required_without:task_id', 'nullable', 'regex:/^VIEC-\d+$/'],
            'by' => ['required', 'email'],
            'note' => ['nullable', 'string', 'max:500'],
        ] + $extraRules);

        $id = $data['task_id'] ?? (int) substr((string) $data['code'], 5);
        $task = Task::find($id);
        if (! $task) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $email = mb_strtolower($data['by']);
        $by = User::where('email', $email)->first()
            ?? Recipient::where('chat_email', $email)->first()?->user;
        if (! self::mayAct($by, $task)) {
            return response()->json(['error' => 'not_assignee', 'message' => 'Người này không phải người nhận / người giao việc.'], 403);
        }
        $token = $request->attributes->get('data_api_token');
        $via = 'api:'.($token?->client ?? '-');

        try {
            $task = $action($task, $by, $via, $data);
        } catch (DomainException $e) {
            return response()->json(['error' => 'conflict', 'message' => $e->getMessage()], 409);
        }

        return response()->json(['data' => DataApiPresenter::task($task->fresh(['assignees.recipient', 'assigner']))]);
    }
}
