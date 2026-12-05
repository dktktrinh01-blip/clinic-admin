<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Nhật ký xem dữ liệu bệnh nhân (ADR-002). CHỈ THÊM: model + trigger DB chặn sửa/xoá. Ghi qua App\Services\PortalReader. */
class PatientViewLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Nhật ký xem BN không sửa được.'));
        static::deleting(fn () => throw new LogicException('Nhật ký xem BN không xoá được.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
