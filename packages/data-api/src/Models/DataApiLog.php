<?php

namespace Infra\DataApi\Models;

use Illuminate\Database\Eloquent\Model;

class DataApiLog extends Model
{
    protected $table = 'data_api_logs';

    public $timestamps = false;

    protected $fillable = ['token_id', 'client', 'method', 'path', 'status', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
