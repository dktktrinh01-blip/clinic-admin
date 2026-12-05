# ADR-002 – clinic-admin chạy prod trên VM 200: Funnel, 2 kết nối DB, bảo mật đăng nhập, nhật ký xem BN

- **Ngày:** 05/12/2026
- **Trạng thái:** Đã chốt (thực hiện ở PR B5; deploy ở B6 do phiên hạ tầng)
- **Người quyết định:** anh (kế hoạch thiết kế lại 05/12 – ADR-002 `infra/infra-docs`); chi tiết kỹ thuật: phiên clinic-admin (VM 220) theo việc giao B5
- **Liên quan:** ADR-001 (pha 1), clinic-manager ADR-057 (schema `portal`), ADR-056 (che tên BN), `infra/conventions/DATA-ZONES.md`
- **Thay:** ADR-001 mục 1 phần prod (VM 230, Postgres riêng, cổng 8082, mạng `apps-api`)

## Bối cảnh
clinic-admin cần đọc một phần dữ liệu app nha khoa (lịch hẹn, tên BN đã che) và nhân viên phải dùng được từ ngoài phòng khám
(điện thoại, không cài Tailscale). VM 200 đã có Postgres của app nha khoa với schema `portal` (cửa đọc duy nhất, role `clinic_admin_ro`).
Dữ liệu cũ trên VM 230 KHÔNG mang theo (chỉ dữ liệu thử).

## Quyết định
1. **Nơi chạy prod:** VM 200 `/opt/clinic-admin` (user `bsdadmin`), deploy bằng tag `v*` → runner `clinic-prod` →
   `sudo -n -u bsdadmin /opt/clinic-admin/deploy.sh "<tag>"`. VM 230 thôi chạy clinic-admin.
2. **Không Postgres riêng ở prod** – dùng Postgres chung của VM 200 qua mạng docker NGOÀI `clinic-db` (internal: true), alias `clinic-db-postgres`.
   App chỉ ở mạng riêng của stack + `clinic-db`; không vào `nhakhoa_default`. Redis riêng giữ lại (giới hạn 64 MB). Giới hạn RAM: app 512 MB, redis 96 MB, tailscale 128 MB.
   Dev (VM 220) vẫn có Postgres riêng trong `compose.override.yml`.
3. **Hai kết nối DB:**
   - `pgsql` → DB `clinic_admin`, user `clinic_admin` (chủ DB, migrate được).
   - `portal` → DB `nhakhoa`, user `clinic_admin_ro`, `search_path=portal`, CHỈ ĐỌC (role chỉ có SELECT `portal.*` + `default_transaction_read_only`).
     Không migration nào chạy trên kết nối này; mọi truy vấn đi qua `App\Services\PortalReader` (ghi nhật ký).
4. **Ra Internet bằng Tailscale Funnel:** service `tailscale` (image ghim `tailscale/tailscale:v1.104.7`, userspace, state volume),
   node `clinic-admin` (tag `tag:clinic-admin`), `TS_SERVE_CONFIG=docker/tailscale/serve.json`: Funnel :443 → `http://app:8080`.
   App KHÔNG publish cổng. `APP_URL=https://clinic-admin.tail57f8f9.ts.net`; prod ép root URL + https theo APP_URL.
   TrustProxies: tin địa chỉ gửi tới (chỉ có proxy Tailscale tới được app), chỉ dùng `X-Forwarded-For` + `X-Forwarded-Proto`, KHÔNG tin `X-Forwarded-Host`.
5. **Bảo mật đăng nhập** (vì đã ra Internet):
   - 2FA TOTP **bắt buộc mọi user** (Filament 5 MFA `AppAuthentication`, có mã khôi phục). Chưa cài → bị đưa tới trang cài, không dùng được trang nào khác.
     Khoá bí mật + mã khôi phục lưu mã hoá (APP_KEY). Mất điện thoại: `php artisan app:reset-password <email> --reset-2fa`.
   - Khoá tài khoản: sai mật khẩu **hoặc** mã 2FA `LOGIN_MAX_ATTEMPTS`=5 lần trong `LOGIN_LOCK_MINUTES`=15 phút → khoá 15 phút (theo email, bộ đếm trong Redis), ghi log `warning`.
     Thêm giới hạn sẵn của Filament 5 lần/phút theo IP.
   - Tự đăng xuất khi không dùng `SESSION_IDLE_MINUTES`=20 phút (middleware `LogoutWhenIdle` + trình duyệt tự tải lại trang khi hết hạn để không lộ dữ liệu trên màn hình).
     Bỏ ô "ghi nhớ đăng nhập". `SESSION_LIFETIME` = idle.
   - Cookie: `secure`, `http_only`, `same_site=lax` (prod).
6. **Nhật ký xem BN** – bảng `patient_view_logs` (ai, email, lúc nào, IP, user agent, nguồn, bộ lọc, số dòng): mỗi lần tải dữ liệu từ `portal` ghi 1 dòng.
   Chỉ thêm: model chặn sửa/xoá + **trigger DB** chặn UPDATE/DELETE/TRUNCATE. Chủ xem ở "Quản trị (Chủ) → Nhật ký xem BN"; không ai sửa/xoá từ UI.
7. **Trang thử "Lịch hẹn"** (Filament) đọc `portal.lich_hen` theo ngày (giờ VN). Quyền `lich_hen.view`: Chủ luôn có, Lễ tân bật sẵn (migration), vai trò khác Chủ tick.
8. **Dev/test:** init SQL `docker/postgres/20-portal-dev.sql` tạo DB GIẢ `nhakhoa_portal_dev` có schema `portal` + view `lich_hen` CÙNG CỘT prod
   + role `clinic_admin_ro` (mật khẩu giả `dev-only-ro`) + vài dòng giả (ngày tính theo hôm nay). Test đọc cùng DB đó.
9. **Backup:** `deploy.sh` dump DB `clinic_admin` (pg_dump -Fc qua container `postgres:17-alpine` trên mạng `clinic-db`) trước mỗi deploy vào
   `/opt/backups/clinic-admin/` (giữ 10 bản); Synology kéo `/opt/backups/` hằng đêm.

## Hệ quả / việc sau
- **n8n** còn ở VM 230 → bỏ mạng `apps-api` / alias `clinic-admin-app`; Data API tạm không có bên gọi nội bộ. Nối lại n8n ↔ clinic-admin = việc sau
  (n8n chuyển VM 200, hoặc gọi qua Funnel bằng token Data API) – cần ADR riêng.
- Data API `/api/data/v1/*` cũng ra Internet qua Funnel (bảo vệ bằng token + scope). Nếu chưa dùng có thể chặn sau.
- Backup hằng đêm DB `clinic_admin` + volume `clinic-admin_clinic_admin_storage` (file scan) nằm trong lịch backup VM 200 (phiên hạ tầng).
- Thêm view `portal.*` mới = migration bên clinic-manager + cập nhật `20-portal-dev.sql` (cùng cột) + trang đọc qua `PortalReader`.
