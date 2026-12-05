<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Khoá tài khoản khi đăng nhập sai nhiều lần (mật khẩu hoặc mã 2FA) – theo EMAIL, không theo IP (ADR-002).
 * Mặc định 5 lần sai / 15 phút → khoá 15 phút (config auth.lockout, env LOGIN_MAX_ATTEMPTS / LOGIN_LOCK_MINUTES).
 * Ngoài ra Filament còn giới hạn 5 lần/phút theo IP.
 */
class AccountLockout
{
    public function isLocked(string $email): bool
    {
        return RateLimiter::tooManyAttempts($this->key($email), $this->maxAttempts());
    }

    public function secondsLeft(string $email): int
    {
        return RateLimiter::availableIn($this->key($email));
    }

    /** Ghi 1 lần sai; trả true nếu lần này làm tài khoản bị khoá. */
    public function hit(string $email, ?string $ip): bool
    {
        $attempts = RateLimiter::hit($this->key($email), $this->lockMinutes() * 60);
        Log::warning('Đăng nhập sai', ['email' => $this->normalize($email), 'ip' => $ip, 'attempts' => $attempts]);

        if ($attempts >= $this->maxAttempts()) {
            Log::warning('Khoá tài khoản do sai nhiều lần', [
                'email' => $this->normalize($email), 'ip' => $ip, 'minutes' => $this->lockMinutes(),
            ]);

            return true;
        }

        return false;
    }

    public function clear(string $email): void
    {
        RateLimiter::clear($this->key($email));
    }

    public function lockMinutes(): int
    {
        return max(1, (int) config('auth.lockout.lock_minutes', 15));
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('auth.lockout.max_attempts', 5));
    }

    private function key(string $email): string
    {
        return 'login-lockout:'.hash('sha256', $this->normalize($email));
    }

    private function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
