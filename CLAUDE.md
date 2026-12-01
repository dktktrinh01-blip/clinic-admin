# clinic-admin – CLAUDE.md (tầng 1, ≤80 dòng)

Quy tắc chung: xem `assistant/memory/CLAUDE.md` (bản gốc, tầng 0); dưới đây chỉ là phần riêng của dự án.

## App là gì
- App quản trị Nha khoa Thiên Thanh (vùng Vàng – `infra/conventions/DATA-ZONES.md`): giấy tờ - <1–3 dòng: làm gì, cho ai>. hạn, việc, người nhận tin, Data API. Dùng chung cho anh + nhân viên theo vai trò.

## Nơi chạy
- Dev: VM 220 `/data/projects/clinic-admin` – https://dev-lab.tail57f8f9.ts.net:8447 (`dev-switch clinic-admin`).
- Prod: <VM 230 `/srv/clinic-admin` | VM 200 `/opt/…`> – <URL>. Deploy: tag `v*` → `deploy.sh` (skill `release`).

## Stack
- Laravel + Filament / PHP 8.4 / Postgres / Redis (khuôn như Tools Hub); package `infra/conventions/template/data-api`. Compose project `clinic-admin`; service `app`, `postgres`, `redis`.

## Lệnh hay dùng (dev)
```bash
docker compose up -d --wait            # bật (hoặc dev-switch clinic-admin)
docker compose exec app php artisan test
docker compose exec app php artisan migrate
```

## Ngoại lệ so với tầng 0
- không có.

## Tài liệu (tầng 3 – đọc khi cần)
- Tổng quan: `docs/overview/` · Quyết định: `docs/decisions/` · Runbook: `docs/runbooks/` · Nhật ký: `docs/journal/YYYY-MM.md`.

## Status (5 mục gần nhất – cũ chuyển `docs/archive/status.md`)
- 2026-12-01 – tạo repo từ `infra/conventions/template/` (phiên hạ tầng, lô tổng quản) – khung trống, chờ thợ dựng
