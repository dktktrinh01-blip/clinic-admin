<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tự đăng xuất khi không dùng quá auth.idle_minutes phút (env SESSION_IDLE_MINUTES, ADR-002).
 * Phía trình duyệt: script trong AdminPanelProvider tải lại trang khi hết hạn → màn hình không còn để lộ dữ liệu.
 */
class LogoutWhenIdle
{
    public const SESSION_KEY = 'idle.last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $idleSeconds = max(1, (int) config('auth.idle_minutes', 20)) * 60;
        $guard = Filament::auth();

        if ($guard->check()) {
            $last = (int) $request->session()->get(self::SESSION_KEY, time());

            if (time() - $last > $idleSeconds) {
                Log::info('Tự đăng xuất do không dùng', ['user_id' => $guard->id()]);
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->guest(Filament::getLoginUrl());
            }

            $request->session()->put(self::SESSION_KEY, time());
        }

        return $next($request);
    }
}
