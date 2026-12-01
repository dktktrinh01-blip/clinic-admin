<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Người nhận tin Google Chat: nhân viên ↔ email Google cá nhân. */
class Recipient extends Model
{
    protected $fillable = ['user_id', 'name', 'chat_email', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(RecipientGroup::class, 'recipient_group_recipient');
    }
}
