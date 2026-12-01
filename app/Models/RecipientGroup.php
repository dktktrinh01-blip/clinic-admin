<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Nhóm nhận tin (lễ tân, bác sĩ, phụ tá…) ↔ space Google Chat. */
class RecipientGroup extends Model
{
    protected $fillable = ['slug', 'name', 'chat_space'];

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(Recipient::class, 'recipient_group_recipient');
    }
}
