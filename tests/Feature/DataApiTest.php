<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Recipient;
use App\Models\RecipientGroup;
use App\Models\Task;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_khong_token_hoac_token_sai_hoac_thu_hoi_401(): void
    {
        $this->getJson('/api/data/v1/tasks')->assertStatus(401)->assertJson(['error' => 'unauthenticated']);
        $this->getJson('/api/data/v1/tasks', ['Authorization' => 'Bearer sai'])->assertStatus(401);
        $revoked = $this->apiToken('n8n', ['read:tasks'], revoked: true);
        $this->getJson('/api/data/v1/tasks', ['Authorization' => "Bearer {$revoked}"])->assertStatus(401);
        $this->assertDatabaseHas('data_api_logs', ['status' => 401, 'path' => '/api/data/v1/tasks']);
    }

    public function test_thieu_scope_403(): void
    {
        $t = $this->apiToken('n8n', ['read:documents']);
        $this->getJson('/api/data/v1/tasks', ['Authorization' => "Bearer {$t}"])
            ->assertStatus(403)->assertJson(['error' => 'forbidden', 'scope' => 'read:tasks']);
        $this->postJson('/api/data/v1/commands/tasks.ack', ['task_id' => 1], ['Authorization' => "Bearer {$t}"])->assertStatus(403);
        $this->postJson('/api/data/v1/summaries', [], ['Authorization' => "Bearer {$t}"])->assertStatus(403);
        $this->assertDatabaseHas('data_api_logs', ['client' => 'n8n', 'status' => 403]);
    }

    public function test_n8n_doc_viec_den_han_200(): void
    {
        $lan = $this->userWithRole(Roles::LE_TAN, ['email' => 'lan@dev.local']);
        Recipient::create(['user_id' => $lan->id, 'name' => 'Lan', 'chat_email' => 'lan.chat@dev.local']);

        $due = Task::factory()->create(['title' => 'Đến hạn', 'due_at' => now()->subHour()]);
        $due->assignees()->attach($lan);
        $today = Task::factory()->create(['title' => 'Hôm nay', 'due_at' => today()->setTime(23, 0)]);
        $today->assignees()->attach($lan);
        $later = Task::factory()->create(['title' => 'Tuần sau', 'due_at' => now()->addWeek()]);
        $done = Task::factory()->create(['title' => 'Xong rồi', 'due_at' => now()->subDay(), 'status' => 'xong']);
        $snoozed = Task::factory()->create(['title' => 'Đang hoãn', 'due_at' => now()->subDay(), 'snoozed_until' => now()->addHour()]);

        $t = $this->apiToken('n8n', ['read:tasks']);
        $res = $this->getJson('/api/data/v1/tasks?due=1', ['Authorization' => "Bearer {$t}"])->assertOk();

        $res->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('data.0.code', $due->code())
            ->assertJsonPath('data.0.assignees.0.chat_email', 'lan.chat@dev.local');
        $titles = collect($res->json('data'))->pluck('title');
        $this->assertEqualsCanonicalizing(['Đến hạn', 'Hôm nay'], $titles->all());

        // lọc chuẩn ?from=&to= theo due_at + phân trang
        $this->getJson('/api/data/v1/tasks?from='.now()->addDays(6)->toDateString().'&per_page=1', ['Authorization' => "Bearer {$t}"])
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $later->id);
        $this->getJson('/api/data/v1/tasks?assignee=lan.chat@dev.local', ['Authorization' => "Bearer {$t}"])
            ->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/data/v1/tasks?per_page=500', ['Authorization' => "Bearer {$t}"])->assertStatus(422);

        $this->assertDatabaseHas('data_api_logs', ['client' => 'n8n', 'status' => 200, 'method' => 'GET']);
    }

    public function test_doc_giay_to_va_nguoi_nhan_200(): void
    {
        Document::factory()->create(['name' => 'Sắp hết', 'expires_on' => today()->addDays(20)]);
        Document::factory()->create(['name' => 'Còn lâu', 'expires_on' => today()->addDays(300)]);
        $g = RecipientGroup::create(['slug' => 'le-tan', 'name' => 'Lễ tân', 'chat_space' => 'spaces/X']);
        $r = Recipient::create(['name' => 'Lan', 'chat_email' => 'lan.chat@dev.local']);
        $r->groups()->attach($g);
        Recipient::create(['name' => 'Nghỉ', 'chat_email' => 'off@dev.local', 'is_active' => false]);

        $t = $this->apiToken('n8n', ['read:documents', 'read:recipients']);
        $this->getJson('/api/data/v1/documents?expiring_within=30', ['Authorization' => "Bearer {$t}"])
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Sắp hết')
            ->assertJsonPath('data.0.days_left', 20)
            ->assertJsonPath('data.0.next_reminder_on', today()->addDays(13)->toDateString())
            ->assertJsonMissingPath('data.0.scan_path');

        $this->getJson('/api/data/v1/recipients?group=le-tan', ['Authorization' => "Bearer {$t}"])
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.groups.0.chat_space', 'spaces/X');
    }
}
