<?php

// Thông báo đẩy web (PWA). Khoá VAPID trong .env (php artisan push:vapid). Thiếu khoá = không gửi (không lỗi).
return [
    'subject' => env('VAPID_SUBJECT', ''),
    'public_key' => env('VAPID_PUBLIC_KEY', ''),
    'private_key' => env('VAPID_PRIVATE_KEY', ''),
];
