<?php

namespace App\Filament\Auth;

use App\Services\AccountLockout;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Đăng nhập (ADR-002): email + mật khẩu + mã 2FA; KHÔNG "ghi nhớ đăng nhập" (để tự đăng xuất khi không dùng có hiệu lực);
 * sai mật khẩu / mã 2FA nhiều lần → khoá tài khoản (App\Services\AccountLockout).
 */
class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
        ]);
    }

    public function authenticate(): ?LoginResponse
    {
        $email = (string) ($this->data['email'] ?? '');
        $lockout = app(AccountLockout::class);

        if ($email !== '' && $lockout->isLocked($email)) {
            $this->notifyLocked($lockout->secondsLeft($email));
            throw ValidationException::withMessages([
                'data.email' => 'Tài khoản đang tạm khoá do đăng nhập sai nhiều lần. Thử lại sau.',
            ]);
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $e) {
            // Sai mật khẩu hoặc sai mã 2FA (lỗi "bắt buộc nhập" khi email trống thì bỏ qua)
            if ($email !== '' && $lockout->hit($email, request()->ip())) {
                $this->notifyLocked($lockout->lockMinutes() * 60);
            }
            throw $e;
        }

        if ($response !== null && $email !== '') {
            $lockout->clear($email);
        }

        return $response;
    }

    private function notifyLocked(int $seconds): void
    {
        Notification::make()
            ->title('Tài khoản tạm khoá')
            ->body('Đăng nhập sai quá nhiều lần. Thử lại sau khoảng '.max(1, (int) ceil($seconds / 60)).' phút.')
            ->danger()
            ->send();
    }
}
