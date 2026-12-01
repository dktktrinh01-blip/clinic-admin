<?php

namespace App\Filament\Pages;

use App\Services\WebPush;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/** Bật/tắt thông báo đẩy trên thiết bị đang dùng + hướng dẫn cài app lên màn hình (PWA). */
class PushSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Thông báo & cài app';

    protected static ?string $title = 'Thông báo & cài app';

    protected static ?string $slug = 'thong-bao';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.push-settings';

    protected function getViewData(): array
    {
        return [
            'enabled' => app(WebPush::class)->enabled(),
            'devices' => Auth::user()->pushSubscriptions()->count(),
        ];
    }
}
