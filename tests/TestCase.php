<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Infra\DataApi\Models\DataApiToken;

abstract class TestCase extends BaseTestCase
{
    protected function userWithRole(string $role, array $attrs = []): User
    {
        return User::factory()->create($attrs)->assignRole($role);
    }

    /** Cấp token Data API như `php artisan data-api:token` – trả token thô. */
    protected function apiToken(string $client, array $scopes, bool $revoked = false): string
    {
        $plain = 'test-'.bin2hex(random_bytes(16));
        DataApiToken::create([
            'client' => $client,
            'token_hash' => DataApiToken::hash($plain),
            'scopes' => $scopes,
            'revoked_at' => $revoked ? now() : null,
        ]);

        return $plain;
    }
}
