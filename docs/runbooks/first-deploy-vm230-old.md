# (CŨ – thay bằng b6-deploy-vm200.md, ADR-002) Runbook – deploy lần đầu clinic-admin lên VM 230

1. `git clone` bằng user `deploy-*` vào `/srv/clinic-admin`.
2. `.env.prod` (chmod 600) từ `.env.example`: `APP_KEY` (`docker run --rm clinic-admin-app:prod php artisan key:generate --show` sau khi build, hoặc sinh base64 32 byte),
   `DB_PASSWORD` ngẫu nhiên, `VAPID_SUBJECT/PUBLIC/PRIVATE` (`php artisan push:vapid`; để trống = tắt push).
3. `./deploy.sh vYYYY.MM.DD-N` (tự tạo network `apps-api` nếu thiếu, migrate trong entrypoint – vai trò tạo bằng migration).
4. `sudo tailscale serve --bg --https=8447 http://127.0.0.1:8082`.
5. Chủ đầu tiên: `docker compose -p clinic-admin -f compose.yml -f compose.prod.yml --env-file .env.prod exec app php artisan app:create-owner <email> "<tên>"` (mật khẩu in 1 lần → đưa anh).
6. Token n8n: `… exec app php artisan data-api:token n8n --scope=read:tasks --scope=read:documents --scope=read:recipients --scope=write:tasks.ack --scope=write:tasks.done --scope=write:tasks.snooze`
   → credentials n8n (không ghi git/nhật ký). Token clinic-manager (`write:summaries`) chỉ khi pha đẩy số bắt đầu.
7. n8n gắn network `apps-api` → gọi `http://clinic-admin-app:8080/api/data/v1/...`.
8. Backup: thêm `pg_dump` DB `clinic_admin` vào lịch backup VM 230 (DATA-ZONES luật 8) + volume `clinic-admin_clinic_admin_storage` (file scan).
