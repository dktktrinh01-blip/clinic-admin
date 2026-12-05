<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Http\Middleware\LogoutWhenIdle;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class) // email + mật khẩu + 2FA; không "ghi nhớ"; khoá khi sai nhiều lần; không đăng ký tự do
            ->profile(isSimple: false) // đổi mật khẩu, quản lý 2FA / mã khôi phục
            // 2FA TOTP BẮT BUỘC mọi user: chưa cài → bị đưa tới trang cài trước khi dùng (ADR-002)
            ->multiFactorAuthentication([
                AppAuthentication::make()->brandName('Nha khoa Thiên Thanh')->recoverable(),
            ], isRequired: true)
            ->brandName(config('app.name', 'clinic-admin'))
            ->colors(['primary' => Color::Sky])
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->pages([Dashboard::class])
            // PWA: manifest + service worker + đăng ký thông báo đẩy (public/manifest.webmanifest, public/sw.js, public/js/pwa.js)
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render(<<<'BLADE'
                <link rel="manifest" href="/manifest.webmanifest">
                <meta name="theme-color" content="#0284c7">
                <meta name="mobile-web-app-capable" content="yes">
                <meta name="apple-mobile-web-app-capable" content="yes">
                <link rel="apple-touch-icon" href="/icons/icon-192.png">
                <meta name="vapid-public-key" content="{{ config('webpush.public_key') }}">
                BLADE))
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => '<script src="/js/pwa.js" defer></script>')
            // Tự đăng xuất khi không dùng: hết hạn → tải lại trang → LogoutWhenIdle đưa về đăng nhập (màn hình không còn dữ liệu)
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => auth()->check() ? Blade::render(<<<'BLADE'
                <script>
                (() => {
                    const ms = {{ (int) config('auth.idle_minutes', 20) }} * 60 * 1000 + 5000;
                    let t;
                    const arm = () => { clearTimeout(t); t = setTimeout(() => window.location.reload(), ms); };
                    arm();
                    document.addEventListener('livewire:init', () => Livewire.hook('request', () => arm()));
                })();
                </script>
                BLADE) : '')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class, LogoutWhenIdle::class]);
    }
}
