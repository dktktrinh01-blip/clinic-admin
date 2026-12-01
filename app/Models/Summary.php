<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Số gộp clinic-manager đẩy sang (chưa dùng ở pha 1). */
class Summary extends Model
{
    protected $fillable = ['source', 'kind', 'period', 'key', 'metrics'];

    protected function casts(): array
    {
        return ['metrics' => 'array'];
    }
}
