# clinic-admin – CLAUDE.md (tầng 1, ≤80 dòng)

Quy tắc chung: xem `assistant/memory/CLAUDE.md` (bản gốc, tầng 0); dưới đây chỉ là phần riêng của dự án.

## App là gì
- App quản trị Nha khoa Thiên Thanh (vùng Vàng – `infra/conventions/DATA-ZONES.md`): giấy tờ & hạn, việc, người nhận tin, Data API. Dùng chung cho anh + nhân viên theo vai trò.

## Nơi chạy
- Dev: VM 220 `/data/projects/clinic-admin` – https://dev-lab.tail57f8f9.ts.net:8447 (`dev-switch clinic-admin`).
- Prod (ADR-002): VM 200 `/opt/clinic-admin` (bsdadmin) – https://clinic-admin.tail57f8f9.ts.net (Tailscale Funnel, service `tailscale`; app không publish cổng).
  Deploy: tag `v*` → runner `clinic-prod` → `sudo -n -u bsdadmin /opt/clinic-admin/deploy.sh <tag>` (dump DB → `/opt/backups/clinic-admin/`). Lần đầu: `docs/runbooks/b6-deploy-vm200.md`.

## Stack (ADR-001)
- Laravel 13 + Filament 5 / PHP 8.4 (FrankenPHP) / Postgres 17 + Redis riêng. Compose project `clinic-admin`: `compose.yml` (app, redis), dev thêm `postgres` (`compose.override.yml`), prod thêm `tailscale` + mạng ngoài `clinic-db` (Postgres chung VM 200, alias `clinic-db-postgres`).
- 2 kết nối DB (ADR-002): `pgsql` (DB `clinic_admin`, migrate) + `portal` CHỈ ĐỌC (DB `nhakhoa`, role `clinic_admin_ro`, view `portal.*`) – chỉ đọc qua `App\Services\PortalReader` (ghi `patient_view_logs`, append-only). Dev/test: DB GIẢ `nhakhoa_portal_dev` (`docker/postgres/20-portal-dev.sql`).
- Đăng nhập (ADR-002): 2FA TOTP bắt buộc, khoá sau 5 lần sai/15 phút (`AccountLockout`), tự đăng xuất 20 phút (`LogoutWhenIdle`), không "ghi nhớ".
- Data API: `packages/data-api/` (chép từ `infra/conventions/template/data-api`, composer path repo) – route `routes/api.php`, controller `app/Http/Controllers/DataApi/`.
- Vai trò `chu|thu-ky|le-tan|bac-si|phu-ta` (`app/Support/Roles.php`, tạo bằng migration). Đổi trạng thái việc chỉ qua `App\Services\TaskWorkflow` (ghi `task_logs`).
- n8n (VM 230) tạm không nối (bỏ `apps-api`) – việc sau. PWA: `public/manifest.webmanifest`, `public/sw.js`, `public/js/pwa.js`; VAPID trong `.env`.

## Lệnh hay dùng (dev)
```bash
docker compose up -d --wait            # bật (hoặc dev-switch clinic-admin)
docker compose exec app php artisan test
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed          # dữ liệu GIẢ (*@dev.local, mật khẩu "password"), không chạy prod
docker compose exec app vendor/bin/pint               # định dạng code
docker compose exec app php artisan data-api:token n8n --scope=read:tasks --scope=write:tasks.ack   # token in 1 lần
docker compose exec app php artisan app:create-owner <email> "<tên>"                                # Chủ đầu tiên (prod)
docker compose exec app php artisan app:reset-password <email> [--reset-2fa]                       # quên mật khẩu / mất điện thoại 2FA
docker compose exec app php artisan push:vapid        # cặp khoá thông báo đẩy → .env
```
- Test dùng DB `clinic_admin_test` + `nhakhoa_portal_dev` (init SQL `docker/postgres/*.sql` khi volume trống; volume cũ: `docker compose exec postgres psql -U clinic_admin -d postgres -f /docker-entrypoint-initdb.d/<file>`).
- Seeder: user giả chưa có 2FA → lần đầu đăng nhập phải cài (app Authenticator). Factory user có sẵn 2FA (`withoutMfa()` = chưa).
- Filament 5: closure tiêm tham số THEO TÊN (`fn ($query)`, không `$q`); hàm policy thiếu = cho phép → khai đủ hàm (xem `OwnerOnlyPolicy`).

## Ngoại lệ so với tầng 0
- không có.

## Tài liệu (tầng 3 – đọc khi cần)
- Tổng quan: `docs/overview/` · Quyết định: `docs/decisions/` · Runbook: `docs/runbooks/` · Nhật ký: `docs/journal/YYYY-MM.md`.

## Status (5 mục gần nhất – cũ chuyển `docs/archive/status.md`)
- 2026-12-05 – B5 (ADR-002): chuẩn bị prod VM 200 – Postgres chung qua `clinic-db`, kết nối `portal` chỉ đọc, Funnel, 2FA bắt buộc, khoá tài khoản, tự đăng xuất, nhật ký xem BN, trang Lịch hẹn, deploy.sh/workflow VM 200; 46 test xanh – PR `claude/20261205-b5-vm200`; chờ B6 (phiên hạ tầng)
- 2026-12-01 – fix `app:create-owner` (email rỗng vẫn tạo user → nay validate, chữ thường, trùng báo lỗi) + lệnh mới `app:reset-password <email>`; 32 test xanh – PR `claude/20261201-fix-create-owner`
- 2026-12-01 – bổ sung ADR-001 (10–11): `tasks.ack|done|snooze` bắt buộc `by` (người nhận/người giao/Chủ, khác → 403 `not_assignee`, thiếu → 422); test UI chỉ đổi việc của mình; 26 test xanh – cùng PR #1
- 2026-12-01 – pha 1 (thợ VM 220): khung Laravel/Filament, vai trò, Giấy tờ & hạn, Việc, Người nhận tin, Data API, PWA push – PR `claude/20261201-clinic-admin-phase1`, 21 test xanh; chờ duyệt → deploy VM 230
