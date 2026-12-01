<?php

namespace App\Models;

use App\Enums\Recurrence;
use App\Enums\TaskKind;
use App\Enums\TaskStatus;
use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'topic', 'assigned_by', 'due_at', 'kind', 'recurrence',
        'urgency', 'status', 'snoozed_until', 'completed_at', 'parent_id',
    ];

    protected $attributes = [
        'status' => 'moi', 'kind' => 'dot_xuat', 'urgency' => 'thuong', 'topic' => 'clinic-admin/clinical-operations',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'completed_at' => 'datetime',
            'status' => TaskStatus::class,
            'kind' => TaskKind::class,
            'recurrence' => Recurrence::class,
            'urgency' => Urgency::class,
        ];
    }

    /** Mã việc hiển thị / gửi Google Chat (không kèm nội dung – DATA-ZONES luật 6). */
    public function code(): string
    {
        return 'VIEC-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class)->latest('id');
    }

    /** Việc người này được thấy: có quyền xem tất cả → mọi việc; còn lại → việc giao cho mình hoặc do mình giao. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('tasks.view_all')) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->whereHas('assignees', fn (Builder $a) => $a->whereKey($user->getKey()))
            ->orWhere('assigned_by', $user->getKey()));
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', TaskStatus::openValues());
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assignees()->whereKey($user->getKey())->exists();
    }
}
