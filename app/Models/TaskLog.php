<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nhật ký việc: tạo, ack/done/snooze, đổi trạng thái, nhắc (n8n báo đã nhắc). */
class TaskLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['task_id', 'action', 'from_status', 'to_status', 'user_id', 'via', 'note'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
