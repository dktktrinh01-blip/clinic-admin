# ADR-001 – clinic-admin pha 1: stack, vai trò, Giấy tờ & hạn, Việc, Người nhận tin, Data API, PWA

- **Ngày:** 01/12/2026
- **Trạng thái:** Đã chốt (mục 1 phần prod VM 230 thay bởi ADR-002)
- **Người quyết định:** anh (chốt nháp 01/12/2026 11:36); chi tiết kỹ thuật: thợ clinic-admin (VM 220) theo lô tổng quản
- **Nguồn:** `drafts` `clinic/clinic-admin/2026-12-01-clinic-admin-bootstrap.md` (da-chot), `assistant/secretary/2026-12-01-system-allocation.md` (mục "Phân quyền clinic-admin"),
  `infra/conventions` `DATA-ZONES.md`, `DATA-API.md`, `template/data-api/`

## Bối cảnh
Cần app quản trị phòng khám **dùng chung** (vùng Vàng) cho anh + nhân viên: giấy tờ & hạn, việc giao, người nhận tin Google Chat,
và một Data API để n8n / thư ký đọc – ghi có kiểm soát. clinic-manager (vùng Đỏ) chỉ **đẩy** số gộp sang.

## Phương án đã cân nhắc
- Postgres chung `pg-apps` vs Postgres riêng trong stack → anh chọn **riêng** (B1, system-allocation).
- Đặt khu riêng của anh trong clinic-admin vs Tools Hub → **Tools Hub** (tách hẳn khỏi quản trị viên phòng khám).
- Vai trò: bảng quyền tự do vs **vai trò cố định + Chủ tick quyền module** cho Thư ký (mở dần) → chọn cái sau.

## Quyết định
1. **Stack** theo khuôn Tools Hub: Laravel 13 + Filament 5, PHP 8.4 (FrankenPHP), Postgres 17 + Redis **riêng** trong compose project `clinic-admin`.
   Cổng chỉ 127.0.0.1: dev 8047 (→ `dev-lab:8447`), prod 8082 (→ `apps-prod:8447`). Không publish Postgres/Redis.
   Prod: `app` thêm vào network ngoài `apps-api`, alias `clinic-admin-app` (n8n gọi `http://clinic-admin-app:8080`); `deploy.sh` tạo network nếu thiếu.
2. **Đăng nhập** email + mật khẩu (không bắt buộc Google). Không đăng ký tự do; Chủ tạo tài khoản (`php artisan app:create-owner` cho Chủ đầu tiên).
3. **Vai trò** (spatie/laravel-permission, tạo bằng migration): `chu` (toàn quyền qua `Gate::before`), `thu-ky`, `le-tan`, `bac-si`, `phu-ta`.
   Quyền module Chủ tick: `tasks.view_all`, `tasks.manage`, `documents.view`, `documents.manage`, `recipients.manage` (Thư ký mặc định 2 quyền việc).
   **Chỉ Chủ** (không có trong danh sách tick): tài khoản, phân quyền, (pha 2) lương/hoa hồng người khác, hồ sơ nhân sự chi tiết.
   Lễ tân / Bác sĩ / Phụ tá: chỉ thấy việc giao cho mình (hoặc do mình giao).
4. **Giấy tờ & hạn**: tên, loại, cơ quan cấp, số, ngày cấp, ngày hết hạn, mốc nhắc (mặc định 90/30/7), người phụ trách, file scan (disk riêng tư, tải qua route có kiểm quyền), ghi chú, topic `clinic-admin/*`.
   Nhập hàng loạt CSV (`,` hoặc `;`) / Excel `.xlsx` – mẫu `public/samples/giay-to-mau.csv`.
5. **Việc**: tiêu đề, mô tả, topic, người giao, nhiều người nhận, hạn, loại (đột xuất / định kỳ: ngày/tuần/tháng/quý/năm), mức khẩn, trạng thái
   (mới · đã xem · đang làm · xong · huỷ), hoãn nhắc, **nhật ký** `task_logs` (tạo/ack/done/snooze/đổi trạng thái; ai, qua app hay `api:<bên gọi>`).
   Mọi đổi trạng thái đi qua `App\Services\TaskWorkflow`. Việc định kỳ xong → tự tạo lần kế tiếp. Không xoá việc (huỷ thay xoá).
6. **Người nhận tin**: `recipients` (nhân viên ↔ email Google cá nhân) + `recipient_groups` (lễ tân / bác sĩ / phụ tá ↔ space Google Chat).
7. **Data API v1** theo khuôn conventions (package `infra/data-api` chép vào `packages/data-api/`):
   GET `tasks` (`?due=1`, `status`, `assignee`), `documents` (`expiring_within`), `recipients` (`group`);
   POST `commands/tasks.ack|tasks.done|tasks.snooze`; POST `summaries` (scope `write:summaries`, chỉ số gộp – key là mã, metrics chỉ số, trường lạ → 422; chưa dùng ở pha 1).
8. **PWA + thông báo đẩy web**: manifest, service worker, trang "Thông báo & cài app", bảng `push_subscriptions`, khoá VAPID trong `.env`
   (`php artisan push:vapid`; trống = tắt gửi). Gửi khi có việc mới giao cho người nhận.
9. Pha 1 chưa có worker/scheduler (queue `sync`); nhắc theo lịch do **n8n** gọi Data API.

## Quyết định bổ sung (anh chốt 01/12/2026, qua tổng quản CT 221)
10. **Chặn người này xem / thao tác việc người kia.** Lệnh `POST commands/tasks.ack|tasks.done|tasks.snooze` **bắt buộc `by`** (email đăng nhập
    hoặc `chat_email` người nhận tin). Thiếu `by` → **422**. `by` phải là **người nhận** của việc, **người giao**, hoặc **Chủ**
    (tài khoản đang hoạt động) – không thì **403** `{"error":"not_assignee"}` (email lạ cũng 403). Thứ tự kiểm: 422 → 404 → 403 → 409.
    Thư ký có `tasks.view_all` nhưng không phải người nhận / người giao → vẫn 403 qua API.
    Giao diện: Lễ tân / Bác sĩ / Phụ tá chỉ thấy + đổi trạng thái việc của chính mình (đã đúng từ pha 1 – `Task::visibleTo`, `TaskPolicy::changeStatus`; thêm test).
    `GET tasks?assignee=` giữ nguyên (n8n cần).
11. **Luật che tên bệnh nhân** (vùng Đỏ → Vàng) đổi: chữ đầu luôn chỉ còn ký tự đầu; hiện đủ tối đa 2 chữ cuối
    (`T.` · `N. An` · `H. Lê Trình` · `H. L. Hải Trình`). clinic-admin hiện **không** nhận / che tên bệnh nhân
    (`summaries` chỉ nhận mã + số, trường lạ → 422) → không có code phải sửa; luật gốc ở `infra/conventions/DATA-ZONES.md`.

## Lý do
- Cùng khuôn Tools Hub → build/deploy/backup quen thuộc; DB riêng → sự cố không lan, quyền nằm ở app (DATA-ZONES luật 3–5).
- Một chỗ đổi trạng thái việc + nhật ký → giao diện và n8n cho kết quả như nhau, truy vết được.
- Summaries chỉ nhận mã + số → tên đầy đủ / SĐT bệnh nhân không thể lọt vào vùng Vàng qua endpoint này.

## Hệ quả
- Thêm endpoint → cập nhật bảng `infra/conventions/DATA-API.md` (bảng đề xuất nằm trong mô tả PR pha 1).
- Package `infra/data-api` cần sửa ở bản gốc: thêm `illuminate/*: ^13.0`, thêm `"version"` để `"*"` cài được qua path repository (ghi trong PR).
- Prod cần: `.env.prod` (APP_KEY, DB_PASSWORD, VAPID_*), `tailscale serve --https=8447 → 127.0.0.1:8082`, tạo Chủ bằng `app:create-owner`, cấp token n8n bằng `data-api:token`.
- Pha 2: phiếu lương/hoa hồng + nút xác nhận (cần số từ clinic-manager qua `summaries`).
