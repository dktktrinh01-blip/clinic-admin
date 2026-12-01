<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    public const DEFAULT_REMIND_DAYS = [90, 30, 7];

    protected $fillable = [
        'name', 'type', 'issuer', 'number', 'issued_on', 'expires_on', 'remind_days',
        'owner_id', 'scan_path', 'notes', 'topic',
    ];

    protected $attributes = ['remind_days' => '[90,30,7]', 'topic' => 'clinic-admin/legal-and-compliance'];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'issued_on' => 'date',
            'expires_on' => 'date',
            'remind_days' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Số ngày còn lại tới hạn (âm = quá hạn; null = không hết hạn). */
    public function daysLeft(): ?int
    {
        return $this->expires_on ? (int) today()->diffInDays($this->expires_on, false) : null;
    }

    /** Mốc nhắc gần nhất chưa qua (số ngày trước hạn), null nếu đã qua hết / không hạn. */
    public function nextReminder(): ?string
    {
        if (! $this->expires_on) {
            return null;
        }
        $dates = collect($this->remind_days ?: self::DEFAULT_REMIND_DAYS)
            ->map(fn ($d) => $this->expires_on->copy()->subDays((int) $d))
            ->filter(fn ($d) => $d->gte(today()))
            ->sort();

        return $dates->first()?->toDateString();
    }
}
