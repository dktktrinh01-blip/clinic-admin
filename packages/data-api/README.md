# infra/data-api – package Laravel cho khuôn Data API

Khuôn: `../../DATA-API.md`. Luật vùng dữ liệu: `../../DATA-ZONES.md`.

## Dùng trong app
1. Chép thư mục này vào app: `packages/data-api/` (chép, không symlink – app tự chứa, deploy bằng tag như thường).
2. `composer.json` của app:
   ```json
   "repositories": [{ "type": "path", "url": "packages/data-api" }],
   "require": { "infra/data-api": "*" }
   ```
   rồi `composer update infra/data-api` (trong container dev) → `php artisan migrate`.
3. Route (`routes/api.php`):
   ```php
   Route::prefix('data/v1')->middleware('data-api')->group(function () {
       Route::get('tasks', [TaskDataController::class, 'index'])->middleware('data-api.scope:read:tasks');
       Route::post('commands/tasks.ack', [TaskCommandController::class, 'ack'])->middleware('data-api.scope:write:tasks.ack');
   });
   ```
4. Controller dùng trait `Infra\DataApi\Http\Concerns\RespondsWithDataPage`:
   `return $this->dataPage($request, Task::query(), 'due_date');` (lọc `from`/`to` theo cột ngày, phân trang, khuôn JSON chung).
5. Token: `php artisan data-api:token n8n --scope=read:tasks --scope=write:tasks.ack` (in token 1 lần) · `php artisan data-api:revoke <id>` · `php artisan data-api:tokens`.
6. Thêm endpoint → cập nhật bảng trong `infra/conventions/DATA-API.md` cùng lúc.

Bản gốc ở `infra/conventions/template/data-api`; sửa package = PR repo conventions, app chép lại bản mới.
