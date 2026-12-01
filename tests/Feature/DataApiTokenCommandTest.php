<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Infra\DataApi\Models\DataApiToken;
use Tests\TestCase;

class DataApiTokenCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cap_va_thu_hoi_token(): void
    {
        $this->artisan('data-api:token', ['client' => 'n8n', '--scope' => ['read:tasks', 'write:tasks.ack']])->assertSuccessful();
        $t = DataApiToken::sole();
        $this->assertSame(['read:tasks', 'write:tasks.ack'], $t->scopes);
        $this->artisan('data-api:revoke', ['id' => $t->id])->assertSuccessful();
        $this->assertNotNull($t->fresh()->revoked_at);
        $this->artisan('data-api:token', ['client' => 'x', '--scope' => ['admin']])->assertFailed();
    }
}
