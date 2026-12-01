<?php

namespace Infra\DataApi\Models;

use Illuminate\Database\Eloquent\Model;

class DataApiToken extends Model
{
    protected $table = 'data_api_tokens';

    protected $fillable = ['client', 'token_hash', 'scopes', 'last_used_at', 'revoked_at'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'scopes' => 'array',
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public static function findActive(string $plain): ?self
    {
        return static::where('token_hash', static::hash($plain))->whereNull('revoked_at')->first();
    }

    public function can(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }
}
