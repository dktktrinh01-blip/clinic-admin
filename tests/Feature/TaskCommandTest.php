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
        $h = $this->auth(['write:tasks.done', 'write:tasks.snooze']);

        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id, 'minutes' => 60], $h)
            ->assertOk()->assertJsonPath('data.status', 'moi');
        $this->assertNotNull($task->fresh()->snoozed_until);
        $this->assertDatabaseHas('task_logs', ['task_id' => $task->id, 'action' => 'snooze', 'via' => 'api:n8n']);

        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id, 'note' => 'ok'], $h)
            ->assertOk()->assertJsonPath('data.status', 'xong');
        $this->assertSame('2026-12-08 17:00', Task::where('parent_id', $task->id)->sole()->due_at->format('Y-m-d H:i'));

        // đã xong → 409; không thấy → 404; thân sai → 422
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id], $h)->assertStatus(409);
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => 999999], $h)->assertStatus(404);
        $this->postJson('/api/data/v1/commands/tasks.snooze', ['task_id' => $task->id], $h)->assertStatus(422);
    }

    public function test_scope_ack_khong_cho_done(): void
    {
        $task = Task::factory()->create();
        $this->postJson('/api/data/v1/commands/tasks.done', ['task_id' => $task->id], $this->auth(['write:tasks.ack']))->assertStatus(403);
        $this->assertSame(TaskStatus::Moi, $task->fresh()->status);
    }
}
