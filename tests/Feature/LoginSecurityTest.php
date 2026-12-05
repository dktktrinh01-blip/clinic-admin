<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Http\Middleware\LogoutWhenIdle;
use App\Models\User;
use App\Services\AccountLockout;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** ADR-002: 2FA bắt buộc, khoá tài khoản khi sai nhiều lần, tự đăng xuất khi không dùng, cookie an toàn. */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login-lockout:'.hash('sha256', 'chu@test.local'));
    }

    public function test_trang_dang_nhap_200_va_khong_co_ghi_nho(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('data.remember');
    }

    public function test_chua_cai_2fa_bi_buoc_cai_truoc_khi_dung(): void
    {
        $u = User::factory()->withoutMfa()->create()->assignRole(Roles::LE_TAN);

        $this->actingAs($u)->get('/admin')->assertRedirectContains('/admin/multi-factor-authentication/set-up');
        $this->actingAs($u)->get('/admin/lich-hen')->assertRedirectContains('/admin/multi-factor-authentication/set-up');
        $this->actingAs($u)->get('/admin/multi-factor-authentication/set-up')->assertOk();
    }

    public function test_da_cai_2fa_vao_duoc(): void
    {
        $this->actingAs($this->userWithRole(Roles::LE_TAN))->get('/admin')->assertOk();
    }

    public function test_dang_nhap_can_ma_2fa(): void
    {
        $u = $this->chu();

        $page = Livewire::test(Login::class)
            ->fillForm(['email' => 'chu@test.local', 'password' => 'mat-khau-dung'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertGuest(); // mật khẩu đúng chưa đủ – đang chờ mã 2FA

        $page->set('data.multiFactor.app.code', (new Google2FA)->getCurrentOtp(self::SECRET))
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($u);
    }

    public function test_sai_5_lan_khoa_tai_khoan_ke_ca_mat_khau_dung(): void
    {
        Log::spy();
        $this->chu();

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->fillForm(['email' => 'chu@test.local', 'password' => 'sai-'.$i])
                ->call('authenticate')
                ->assertHasFormErrors(['email']);
        }

        Livewire::test(Login::class)
            ->fillForm(['email' => 'CHU@test.local', 'password' => 'mat-khau-dung'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
        Log::shouldHaveReceived('warning')->with('Khoá tài khoản do sai nhiều lần', \Mockery::type('array'))->once();

        // Hết thời gian khoá (15 phút) → đăng nhập lại được (tới bước 2FA)
        $this->travel(16)->minutes();
        Livewire::test(Login::class)
            ->fillForm(['email' => 'chu@test.local', 'password' => 'mat-khau-dung'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
    }

    public function test_sai_ma_2fa_cung_tinh_vao_khoa(): void
    {
        $this->chu();
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->fillForm(['email' => 'chu@test.local', 'password' => 'mat-khau-dung'])
                ->call('authenticate')
                ->set('data.multiFactor.app.code', '000000')
                ->call('authenticate');
        }
        $this->assertGuest();
        $this->assertTrue(app(AccountLockout::class)->isLocked('chu@test.local'));
    }

    public function test_tu_dang_xuat_khi_khong_dung(): void
    {
        $u = $this->userWithRole(Roles::LE_TAN);

        $this->actingAs($u)->withSession([LogoutWhenIdle::SESSION_KEY => time() - 19 * 60])
            ->get('/admin')->assertOk();

        $this->actingAs($u)->withSession([LogoutWhenIdle::SESSION_KEY => time() - 21 * 60])
            ->get('/admin')->assertRedirect('/admin/login');
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_cau_hinh_prod_cookie_an_toan(): void
    {
        $prod = file_get_contents(base_path('compose.prod.yml'));
        $this->assertStringContainsString('SESSION_SECURE_COOKIE: "true"', $prod);
        $this->assertStringContainsString('APP_URL: https://clinic-admin.tail57f8f9.ts.net', $prod);
        $this->assertTrue(config('session.http_only'));
    }

    public function test_reset_password_xoa_2fa(): void
    {
        $u = $this->chu();
        $this->artisan('app:reset-password', ['email' => 'chu@test.local', '--reset-2fa' => true])->assertSuccessful();
        $this->assertNull($u->fresh()->getAppAuthenticationSecret());
    }

    private function chu(): User
    {
        return User::factory()->create([
            'email' => 'chu@test.local', 'password' => 'mat-khau-dung', 'app_authentication_secret' => self::SECRET,
        ])->assignRole(Roles::CHU);
    }
}
