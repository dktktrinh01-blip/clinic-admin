<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dang_ky_va_huy_push(): void
    {
        $u = $this->userWithRole(Roles::PHU_TA);
        $sub = ['endpoint' => 'https://push.example.test/abc', 'keys' => ['p256dh' => 'BPk', 'auth' => 'xyz'], 'contentEncoding' => 'aes128gcm'];

        $this->postJson('/push/subscriptions', $sub)->assertStatus(401);
        $this->actingAs($u)->postJson('/push/subscriptions', $sub)->assertCreated();
        $this->actingAs($u)->postJson('/push/subscriptions', $sub)->assertCreated(); // lặp → không nhân đôi
        $this->assertSame(1, PushSubscription::count());

        $this->actingAs($u)->deleteJson('/push/subscriptions', ['endpoint' => $sub['endpoint']])->assertOk();
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_pwa_files(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->actingAs($this->userWithRole(Roles::LE_TAN))->get('/admin')
            ->assertSee('/manifest.webmanifest', false)->assertSee('/js/pwa.js', false);
    }
}
