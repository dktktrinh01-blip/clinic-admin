<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** app:create-owner + app:reset-password (lỗi prod 01/12: email rỗng vẫn tạo user). */
class AccountCommandTest extends TestCase
{
    use RefreshDatabase;

    private function lastLine(string $output, int $fromEnd): string
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $output))));

        return $lines[count($lines) - $fromEnd];
    }

    public function test_create_owner_luu_dung_email_va_vai_tro(): void
    {
        $this->artisan('app:create-owner', ['email' => 'dktktrinh01@gmail.com', 'name' => 'admin'])->assertSuccessful();

        $u = User::sole();
        $this->assertSame('dktktrinh01@gmail.com', $u->email);
        $this->assertSame('admin', $u->name);
        $this->assertTrue($u->isOwner());
    }

    public function test_create_owner_chu_hoa_va_khoang_trang_thanh_chu_thuong(): void
    {
        $this->artisan('app:create-owner', ['email' => "  Chu.Phong@Example.COM\u{00A0}", 'name' => 'Chủ'])->assertSuccessful();

        $this->assertSame('chu.phong@example.com', User::sole()->email);
    }

    public function test_create_owner_email_rong_hoac_sai_thi_bao_loi_khong_tao(): void
    {
        foreach (['', '   ', 'admin', 'abc@', '@gmail.com', 'a b@gmail.com'] as $bad) {
            $this->artisan('app:create-owner', ['email' => $bad, 'name' => 'admin'])->assertFailed();
        }
        $this->artisan('app:create-owner', ['email' => 'ok@example.com', 'name' => '  '])->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_create_owner_trung_email_bao_loi(): void
    {
        User::factory()->create(['email' => 'chu@example.com']);

        $this->artisan('app:create-owner', ['email' => 'CHU@example.com', 'name' => 'Chủ 2'])->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_reset_password_doi_mat_khau_khong_ghi_mat_khau_vao_nhat_ky(): void
    {
        $u = User::factory()->create(['email' => 'chu@example.com', 'password' => 'cu-12345678']);
        $u->assignRole(Roles::CHU);
        Log::spy();

        $this->assertSame(0, Artisan::call('app:reset-password', ['email' => ' Chu@Example.com ']));
        $password = $this->lastLine(Artisan::output(), 2);

        $u->refresh();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{16}$/', $password);
        $this->assertTrue(Hash::check($password, $u->password));
        $this->assertFalse(Hash::check('cu-12345678', $u->password));

        Log::shouldHaveReceived('info')->withArgs(function ($message, $context = []) use ($password, $u) {
            return ! str_contains($message.json_encode($context), $password) && ($context['user_id'] ?? null) === $u->id;
        })->once();
    }

    public function test_reset_password_email_khong_co_hoac_sai_thi_bao_loi(): void
    {
        $this->artisan('app:reset-password', ['email' => 'khong-co@example.com'])->assertFailed();
        $this->artisan('app:reset-password', ['email' => ''])->assertFailed();
        $this->artisan('app:reset-password', ['email' => 'sai'])->assertFailed();
    }
}
