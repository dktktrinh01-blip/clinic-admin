<?php

use Illuminate\Support\Facades\Artisan;
use Minishlink\WebPush\VAPID;

// Tạo cặp khoá VAPID cho thông báo đẩy web – in ra 1 lần, dán vào .env / .env.prod (không commit).
Artisan::command('push:vapid', function (): void {
    $keys = VAPID::createVapidKeys();
    $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
    $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
    $this->warn('Dán vào .env (dev) hoặc .env.prod (prod) kèm VAPID_SUBJECT=mailto:…; không ghi vào git / nhật ký.');
})->purpose('Tạo cặp khoá VAPID cho thông báo đẩy web');
