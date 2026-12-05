# Runbook – B6: deploy clinic-admin lần đầu lên VM 200 (phiên hạ tầng)

ADR-002. Không mang dữ liệu cũ VM 230. Bí mật chỉ ghi vào `/opt/clinic-admin/.env.prod` (chmod 600), không ghi git / nhật ký.

## 1. Postgres chung (container `nhakhoa-postgres-1`, superuser của stack nhakhoa)
```sql
-- DB + chủ DB của app (migrate được)
CREATE ROLE clinic_admin LOGIN PASSWORD '<ngẫu nhiên>';
CREATE DATABASE clinic_admin OWNER clinic_admin;
REVOKE ALL ON DATABASE clinic_admin FROM PUBLIC;
-- Role chỉ đọc portal (đã tạo NOLOGIN bởi clinic-manager migration 2026_12_05_100000_create_portal_schema)
ALTER ROLE clinic_admin_ro LOGIN PASSWORD '<ngẫu nhiên>';
ALTER ROLE clinic_admin_ro SET default_transaction_read_only = on;
GRANT CONNECT ON DATABASE nhakhoa TO clinic_admin_ro;   -- nếu PUBLIC đã bị thu CONNECT
REVOKE CONNECT ON DATABASE clinic_admin FROM clinic_admin_ro;
```
- `pg_hba.conf`: image chính thức mặc định `host all all all scram-sha-256` → đủ. Nếu đã siết theo DB/user: thêm
  `host clinic_admin clinic_admin samenet scram-sha-256` và `host nhakhoa clinic_admin_ro samenet scram-sha-256` (hoặc subnet mạng `clinic-db`) rồi reload.
- Kiểm: `clinic_admin_ro` chỉ `SELECT` được `portal.*` (`SELECT count(*) FROM portal.lich_hen;` OK; `SELECT 1 FROM public.patients` → permission denied).

## 2. Mạng `clinic-db`
- `docker network create --internal clinic-db` (deploy.sh cũng tự tạo nếu thiếu).
- clinic-manager: gắn service `postgres` vào mạng ngoài `clinic-db` với alias `clinic-db-postgres` (PR bên clinic-manager, không `docker network connect` tay để khỏi mất sau recreate).

## 3. Thư mục, quyền, sudoers
- `git clone` (user Forgejo `deploy-*` chỉ đọc) → `/opt/clinic-admin`, owner `bsdadmin`.
- `install -d -o bsdadmin -g bsdadmin -m 700 /opt/backups/clinic-admin`.
- sudoers (visudo -f /etc/sudoers.d/clinic-admin-deploy): `deploy-runner ALL=(bsdadmin) NOPASSWD: /opt/clinic-admin/deploy.sh`
  (giống dòng của `/opt/nhakhoa/deploy.sh`). Runner `clinic-prod` (org `clinic`) đã có; workflow `.forgejo/workflows/deploy.yml` dùng sẵn.

## 4. Tailscale
- ACL tailnet: `tagOwners` thêm `tag:clinic-admin`; `nodeAttrs`: `{"target": ["tag:clinic-admin"], "attr": ["funnel"]}`;
  không cấp `tag:clinic-admin` quyền đi tới máy nào trong tailnet (node chỉ nhận vào).
- Auth key: reusable = không, ephemeral = không, pre-approved, tag `tag:clinic-admin` → `TS_AUTHKEY` trong `.env.prod`
  (sau khi node lên có thể xoá khỏi file – state nằm ở volume `clinic-admin_clinic_admin_tailscale`).
- Hostname `clinic-admin` phải trống trong tailnet (xoá node cũ trùng tên nếu có) để URL đúng `https://clinic-admin.tail57f8f9.ts.net`.

## 5. `.env.prod` (mẫu `.env.prod.example`)
`APP_KEY` (`echo "base64:$(openssl rand -base64 32)"`), `DB_PASSWORD`, `PORTAL_DB_PASSWORD`, `TS_AUTHKEY`, (tuỳ) `VAPID_*` (`php artisan push:vapid`). `chmod 600`, owner bsdadmin.

## 6. Deploy + kiểm
- Anh/phiên Code tạo tag `vYYYY.MM.DD-N` trên main → runner chạy deploy.sh; hoặc tay: `sudo -u bsdadmin /opt/clinic-admin/deploy.sh vYYYY.MM.DD-N`.
- deploy.sh: kiểm tag trên main → tạo mạng nếu thiếu → `pg_isready clinic-db-postgres` → pg_dump `clinic_admin` → build → up --wait (migrate trong entrypoint) → `/up` trong container.
- Kiểm ngoài: `curl -I https://clinic-admin.tail57f8f9.ts.net/admin/login` (từ mạng ngoài, 200). `docker logs clinic-admin-tailscale-1` thấy Funnel on.
- RAM: `docker stats --no-stream` (app ≤512 MB, redis ≤96 MB, tailscale ≤128 MB).

## 7. Chủ đầu tiên
```bash
cd /opt/clinic-admin && docker compose -p clinic-admin -f compose.yml -f compose.prod.yml --env-file .env.prod \
  exec app php artisan app:create-owner <email> "<tên>"     # mật khẩu in 1 lần → đưa anh, không ghi nhật ký
```
Anh đăng nhập → bị buộc cài 2FA (quét QR bằng app Authenticator, lưu mã khôi phục). Mất điện thoại: `app:reset-password <email> --reset-2fa`.

## 8. Sau đó
- Lịch backup VM 200: thêm pg_dump hằng đêm DB `clinic_admin` + tar volume `clinic-admin_clinic_admin_storage` vào `/opt/backups/` (deploy.sh chỉ dump trước deploy).
- VM 230: `docker compose -p clinic-admin down` (dữ liệu thử, không mang) + gỡ `tailscale serve :8447` – theo D10 (xoá volume = hỏi anh / chụp snapshot trước).
- Lùi bản: `deploy.sh <tag-trước>`; dữ liệu: `pg_restore -h clinic-db-postgres -U clinic_admin -d clinic_admin --clean /opt/backups/clinic-admin/pre-<tag>-*.dump` (container postgres:17-alpine trên mạng `clinic-db`).
