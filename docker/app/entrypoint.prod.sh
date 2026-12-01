#!/bin/sh
# Chạy mỗi lần container prod khởi động: migrate + cache cấu hình/route/view (khuôn Tools Hub).
set -e
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
exec "$@"
