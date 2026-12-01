<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Recipient;
use App\Models\Task;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCommandTest extends TestCase
{
    use RefreshDatabase;

    private function auth(array $scopes): array
    {
        return ['Authorization' => 'Bearer '.$this->apiToken('n8n', $scopes)];
    }

    public function test_tasks_ack_doi_trang_thai_va_ghi_nhat_ky(): void
    {
        $lan = $this->userWithRole(Roles::LE_TAN);
        Recipient::create(['user_id' => $lan->id, 'name' => 'Lan', 'chat_email' => 'lan.chat@dev.local']);
        $task = Task::factory()->create();
        $task->assignees()->attach($lan);

        $this->postJson('/api/data/v1/commands/tasks.ack', ['code' => $task->code(), 'by' => 'lan.chat@dev.local'], $this->auth(['write:tasks.ack']))
            ->assertOk()->assertJsonPath('data.status', 'da_xem');

        $this->assertSame(TaskStatus::DaXem, $task->fresh()->status);
        $this->assertDatabaseHas('task_logs', [
            'task_id' => $task->id, 'action' => 'ack', 'from_status' => 'moi', 'to_status' => 'da_xem',
            'user_id' => $lan->id, 'via' => 'api:n8n',
        ]);
        $this->assertDatabaseHas('data_api_logs', ['client' => 'n8n', 'path' => '/api/data/v1/commands/tasks.ack', 'status' => 200]);
    }

    public function test_tasks_done_va_snooze(): void
    {
        $task = Task::factory()->create(['kind' => 'dinh_ky', 'recurrence' => 'tuan', 'due_at' => '2026-12-01 17:00:00']);
        $minh = $this->userWithRole(Roles::BAC_SI, ['email' => 'minh@dev.local']);
        $task->assignees()->attach($minh);
        $h = $this->auth(['write:tasks.done', 'write:tasks.snooze']);
        $by = ['by' => 'minh@dev.local'];

        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id, 'minutes' => 60] + $by, $h)
            ->assertOk()->assertJsonPath('data.status', 'moi');
        $this->assertNotNull($task->fresh()->snoozed_until);
        $this->assertDatabaseHas('task_logs', ['task_id' => $task->id, 'action' => 'snooze', 'via' => 'api:n8n']);

        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id, 'note' => 'ok'] + $by, $h)
            ->assertOk()->assertJsonPath('data.status', 'xong');
        $this->assertSame('2026-12-08 17:00', Task::where('parent_id', $task->id)->sole()->due_at->format('Y-m-d H:i'));

        // đã xong → 409; không thấy → 404; thân sai → 422
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id] + $by, $h)->assertStatus(409);
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => 999999] + $by, $h)->assertStatus(404);
        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id] + $by, $h)->assertStatus(422);
    }

    public function test_scope_ack_khong_cho_done(): void
    {
        $task = Task::factory()->create();
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id, 'by' => 'x@dev.local'], $this->auth(['write:tasks.ack']))->assertStatus(403);
        $this->assertSame(TaskStatus::Moi, $task->fresh()->status);
    }

    public function test_thieu_by_la_422(): void
    {
        $task = Task::factory()->create();
        $h = $this->auth(['write:tasks.ack', 'write:tasks.done', 'write:tasks.snooze']);

        foreach (['tasks.ack' => [], 'tasks.done' => [], 'tasks.snooze' => ['minutes' => 30]] as $cmd => $extra) {
            $this->postJson('/api/data/v1/commands/'.$cmd, ['task_id' => $task->id] + $extra, $h)
                ->assertStatus(422)->assertJsonValidationErrors('by');
        }
        $this->assertSame(TaskStatus::Moi, $task->fresh()->status);
        $this->assertDatabaseCount('task_logs', 0);
    }

    public function test_nguoi_khac_khong_thao_tac_viec_cua_nguoi_kia_403(): void
    {
        $chu = $this->userWithRole(Roles::CHU, ['email' => 'chu@dev.local']);
        $lan = $this->userWithRole(Roles::LE_TAN, ['email' => 'lan@dev.local']);
        $hoa = $this->userWithRole(Roles::LE_TAN, ['email' => 'hoa@dev.local']);
        Recipient::create(['user_id' => $hoa->id, 'name' => 'Hoa', 'chat_email' => 'hoa.chat@dev.local']);
        $task = Task::factory()->create(['assigned_by' => $chu->id]);
        $task->assignees()->attach($lan);
        $h = $this->auth(['write:tasks.ack', 'write:tasks.done', 'write:tasks.snooze']);

        // Hoa (email đăng nhập hoặc chat_email) và email lạ → 403 not_assignee, không đổi gì
        foreach (['hoa@dev.local', 'hoa.chat@dev.local', 'la@dev.local'] as $email) {
            foreach (['tasks.ack' => [], 'tasks.done' => [], 'tasks.snooze' => ['minutes' => 30]] as $cmd => $extra) {
                $this->postJson('/api/data/v1/commands/'.$cmd, ['task_id' => $task->id, 'by' => $email] + $extra, $h)
                    ->assertForbidden()->assertJsonPath('error', 'not_assignee');
            }
        }
        $this->assertSame(TaskStatus::Moi, $task->fresh()->status);
        $this->assertNull($task->fresh()->snoozed_until);
        $this->assertDatabaseCount('task_logs', 0);

        // người nhận được; Chủ (người giao) được
        $this->postJson('/api/data/v1/commands/tasks.ack', ['task_id' => $task->id, 'by' => 'LAN@dev.local'], $h)->assertOk();
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id, 'by' => 'chu@dev.local'], $h)
            ->assertOk()->assertJsonPath('data.status', 'xong');
        $this->assertDatabaseHas('task_logs', ['task_id' => $task->id, 'action' => 'done', 'user_id' => $chu->id]);
    }

    public function test_nguoi_giao_khong_phai_chu_va_chu_khong_phai_nguoi_giao_deu_duoc(): void
    {
        $thuKy = $this->userWithRole(Roles::THU_KY, ['email' => 'tk@dev.local']);
        $chu = $this->userWithRole(Roles::CHU, ['email' => 'chu@dev.local']);
        $lan = $this->userWithRole(Roles::LE_TAN);
        $task = Task::factory()->create(['assigned_by' => $thuKy->id]);
        $task->assignees()->attach($lan);
        $h = $this->auth(['write:tasks.snooze']);

        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id, 'by' => 'tk@dev.local', 'minutes' => 10], $h)->assertOk();
        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id, 'by' => 'chu@dev.local', 'minutes' => 20], $h)->assertOk();

        // Thư ký KHÔNG phải người giao / người nhận → 403 dù có quyền xem mọi việc
        $other = Task::factory()->create(['assigned_by' => $chu->id]);
        $other->assignees()->attach($lan);
        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $other->id, 'by' => 'tk@dev.local', 'minutes' => 10], $h)
            ->assertForbidden()->assertJsonPath('error', 'not_assignee');
    }

    public function test_tai_khoan_khoa_khong_thao_tac_duoc(): void
    {
        $lan = $this->userWithRole(Roles::LE_TAN, ['email' => 'lan@dev.local', 'is_active' => false]);
        $task = Task::factory()->create();
        $task->assignees()->attach($lan);

        $this->postJson('/api/data/v1/commands/tasks.ack', ['task_id' => $task->id, 'by' => 'lan@dev.local'], $this->auth(['write:tasks.ack']))
            ->assertForbidden();
    }
}
