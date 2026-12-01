# clinic-admin – CLAUDE.md (tầng 1, ≤80 dòng)

Quy tắc chung: xem `assistant/memory/CLAUDE.md` (bản gốc, tầng 0); dưới đây chỉ là phần riêng của dự án.

## App là gì
- App quản trị Nha khoa Thiên Thanh (vùng Vàng – `infra/conventions/DATA-ZONES.md`): giấy tờ & hạn, việc, người nhận tin, Data API. Dùng chung cho anh + nhân viên theo vai trò.

## Nơi chạy
- Dev: VM 220 `/data/projects/clinic-admin` – https://dev-lab.tail57f8f9.ts.net:8447 (`dev-switch clinic-admin`).
- Prod: VM 230 `/srv/clinic-admin` – https://apps-prod.tail57f8f9.ts.net:8447 (← 127.0.0.1:8082). Deploy: tag `v*` → `deploy.sh` (skill `release`).

## Stack (ADR-001)
- Laravel 13 + Filament 5 / PHP 8.4 (FrankenPHP) / Postgres 17 + Redis riêng (khuôn Tools Hub). Compose project `clinic-admin`; service `app`, `postgres`, `redis`.
- Data API: `packages/data-api/` (chép từ `infra/conventions/template/data-api`, composer path repo) – route `routes/api.php`, controller `app/Http/Controllers/DataApi/`.
- Vai trò `chu|thu-ky|le-tan|bac-si|phu-ta` (`app/Support/Roles.php`, tạo bằng migration). Đổi trạng thái việc chỉ qua `App\Services\TaskWorkflow` (ghi `task_logs`).
- Prod: network ngoài `apps-api`, alias `clinic-admin-app` (n8n). PWA: `public/manifest.webmanifest`, `public/sw.js`, `public/js/pwa.js`; VAPID trong `.env`.

## Lệnh hay dùng (dev)
```bash
docker compose up -d --wait            # bật (hoặc dev-switch clinic-admin)
docker compose exec app php artisan test
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed          # dữ liệu GIẢ (*@dev.local, mật khẩu "password"), không chạy prod
docker compose exec app vendor/bin/pint               # định dạng code
docker compose exec app php artisan data-api:token n8n --scope=read:tasks --scope=write:tasks.ack   # token in 1 lần
docker compose exec app php artisan app:create-owner <email> "<tên>"                                # Chủ đầu tiên (prod)
docker compose exec app php artisan app:reset-password <email>                                     # quên mật khẩu (in 1 lần)
docker compose exec app php artisan push:vapid        # cặp khoá thông báo đẩy → .env
```
- Test dùng DB `clinic_admin_test` (tạo bởi `docker/postgres/10-create-test-db.sql` khi volume trống).
- Filament 5: closure tiêm tham số THEO TÊN (`fn ($query)`, không `$q`); hàm policy thiếu = cho phép → khai đủ hàm (xem `OwnerOnlyPolicy`).

## Ngoại lệ so với tầng 0
- không có.

## Tài liệu (tầng 3 – đọc khi cần)
- Tổng quan: `docs/overview/` · Quyết định: `docs/decisions/` · Runbook: `docs/runbooks/` · Nhật ký: `docs/journal/YYYY-MM.md`.

## Status (5 mục gần nhất – cũ chuyển `docs/archive/status.md`)
- 2026-12-01 – fix `app:create-owner` (email rỗng vẫn tạo user → nay validate, chữ thường, trùng báo lỗi) + lệnh mới `app:reset-password <email>`; 32 test xanh – PR `claude/20261201-fix-create-owner`
- 2026-12-01 – bổ sung ADR-001 (10–11): `tasks.ack|done|snooze` bắt buộc `by` (người nhận/người giao/Chủ, khác → 403 `not_assignee`, thiếu → 422); test UI chỉ đổi việc của mình; 26 test xanh – cùng PR #1
- 2026-12-01 – pha 1 (thợ VM 220): khung Laravel/Filament, vai trò, Giấy tờ & hạn, Việc, Người nhận tin, Data API, PWA push – PR `claude/20261201-clinic-admin-phase1`, 21 test xanh; chờ duyệt → deploy VM 230
- 2026-12-01 – tạo repo từ `infra/conventions/template/` (phiên hạ tầng, lô tổng quản) – khung trống, chờ thợ dựng
