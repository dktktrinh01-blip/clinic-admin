<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\OwnerEmail;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Tạo tài khoản Chủ đầu tiên (prod). Mật khẩu ngẫu nhiên in 1 lần – đổi sau khi đăng nhập.
 * Email sai / rỗng → báo lỗi, KHÔNG tạo (lỗi prod 01/12: đối số email rỗng vẫn tạo user email '').
 */
class CreateOwner extends Command
{
    protected $signature = 'app:create-owner {email : Email đăng nhập} {name : Tên hiển thị}';

    protected $description = 'Tạo tài khoản Chủ (mật khẩu ngẫu nhiên in 1 lần)';

    public function handle(): int
    {
        $raw = (string) $this->argument('email');
        $email = OwnerEmail::normalize($raw);
        if ($email === null) {
            $this->error('Email không hợp lệ: "'.$raw.'" – không tạo tài khoản.');
            $this->line('Dùng: php artisan app:create-owner ten@vidu.com "Tên"');

            return self::FAILURE;
        }
        $name = trim((string) $this->argument('name'));
        if ($name === '') {
            $this->error('Tên rỗng – không tạo tài khoản.');

            return self::FAILURE;
        }
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error("Email {$email} đã có tài khoản – dùng app:reset-password nếu quên mật khẩu.");

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->assignRole(Roles::CHU);
        Log::info('app:create-owner – đã tạo Chủ', ['user_id' => $user->id, 'email' => $email]);

        $this->line("Đã tạo Chủ id={$user->id} {$user->email}");
        $this->line($password);
        $this->warn('Mật khẩu chỉ hiện 1 lần – không ghi vào git / nhật ký.');

        return self::SUCCESS;
    }
}
