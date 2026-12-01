<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Tạo tài khoản Chủ đầu tiên (prod). Mật khẩu ngẫu nhiên in 1 lần – đổi sau khi đăng nhập. */
class CreateOwner extends Command
{
    protected $signature = 'app:create-owner {email} {name}';

    protected $description = 'Tạo tài khoản Chủ (mật khẩu ngẫu nhiên in 1 lần)';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        if (User::where('email', $email)->exists()) {
            $this->error('Email đã có tài khoản.');

            return self::FAILURE;
        }
        $password = Str::password(16, symbols: false);
        $user = User::create(['name' => $this->argument('name'), 'email' => $email, 'password' => $password]);
        $user->assignRole(Roles::CHU);
        $this->line("Đã tạo Chủ id={$user->id} {$email}");
        $this->line($password);
        $this->warn('Mật khẩu chỉ hiện 1 lần – không ghi vào git / nhật ký.');

        return self::SUCCESS;
    }
}
