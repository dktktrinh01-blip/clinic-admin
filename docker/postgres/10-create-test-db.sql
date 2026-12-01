-- Chỉ DEV: DB riêng cho `php artisan test` (phpunit.xml → clinic_admin_test). Chạy 1 lần khi volume postgres còn trống.
CREATE DATABASE clinic_admin_test;
