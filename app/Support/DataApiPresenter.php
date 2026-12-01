<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Recipient;
use App\Models\Task;
use App\Models\User;

/** Khuôn JSON của Data API v1 (đổi không tương thích → v2). */
final class DataApiPresenter
{
    public static function task(Task $t): array
    {
        return [
            'id' => $t->id,
            'code' => $t->code(),
            'title' => $t->title,
            'description' => $t->description,
            'topic' => $t->topic,
            'status' => $t->status->value,
            'urgency' => $t->urgency->value,
            'kind' => $t->kind->value,
            'recurrence' => $t->recurrence?->value,
            'due_at' => $t->due_at?->toIso8601String(),
            'snoozed_until' => $t->snoozed_until?->toIso8601String(),
            'completed_at' => $t->completed_at?->toIso8601String(),
            'assigned_by' => $t->assigner ? self::person($t->assigner) : null,
            'assignees' => $t->assignees->map(fn (User $u) => self::person($u))->values()->all(),
            'url' => url('/admin/tasks/'.$t->id),
        ];
    }

    public static function document(Document $d): array
    {
        return [
            'id' => $d->id,
            'name' => $d->name,
            'type' => $d->type?->value,
            'issuer' => $d->issuer,
            'number' => $d->number,
            'issued_on' => $d->issued_on?->toDateString(),
            'expires_on' => $d->expires_on?->toDateString(),
            'days_left' => $d->daysLeft(),
            'remind_days' => $d->remind_days,
            'next_reminder_on' => $d->nextReminder(),
            'owner' => $d->owner ? self::person($d->owner) : null,
            'has_scan' => filled($d->scan_path),
            'topic' => $d->topic,
        ];
    }

    public static function recipient(Recipient $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'chat_email' => $r->chat_email,
            'user_id' => $r->user_id,
            'roles' => $r->user?->getRoleNames()->values()->all() ?? [],
            'groups' => $r->groups->map(fn ($g) => ['slug' => $g->slug, 'name' => $g->name, 'chat_space' => $g->chat_space])->values()->all(),
        ];
    }

    private static function person(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'chat_email' => $u->recipient?->chat_email];
    }
}
