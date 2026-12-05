<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountLockout;
use App\Support\OwnerEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Đặt lại mật khẩu 1 tài khoản: mật khẩu ngẫu nhiên in 1 lần; nhật ký ghi ai/khi nào, KHÔNG ghi mật khẩu. */
class ResetPassword extends Command
{
    protected $signature = 'app:reset-password {email : Email đăng nhập}
        {--reset-2fa : Xoá 2FA (mất điện thoại) – lần đăng nhập sau bị buộc cài lại}';

    protected $description = 'Đặt lại mật khẩu (ngẫu nhiên, in 1 lần)';

    public function handle(): int
    {
        $raw = (string) $this->argument('email');
        $email = OwnerEmail::normalize($raw);
        if ($email === null) {
            $this->error('Email không hợp lệ: "'.$raw.'".');

            return self::FAILURE;
        }
        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        if (! $user) {
            $this->error("Không có tài khoản {$email}.");

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        $fill = ['password' => $password, 'remember_token' => null];
        if ($this->option('reset-2fa')) {
            $fill += ['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null];
        }
        $user->forceFill($fill)->save();
        app(AccountLockout::class)->clear($user->email);
        Log::info('app:reset-password – đã đặt lại mật khẩu', [
            'user_id' => $user->id, 'email' => $user->email, 'reset_2fa' => (bool) $this->option('reset-2fa'),
        ]);

        $this->line("Đã đặt lại mật khẩu id={$user->id} {$user->email}".($this->option('reset-2fa') ? ' + xoá 2FA (đăng nhập lại sẽ phải cài)' : ''));
        $this->line($password);
        $this->warn('Mật khẩu chỉ hiện 1 lần – không ghi vào git / nhật ký. Đổi sau khi đăng nhập.');

        return self::SUCCESS;
    }
}
