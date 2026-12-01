<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Models\Document;
use App\Models\Task;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Điều kiện xong của nháp: Chủ nhập 1 giấy tờ + 1 việc giao Lễ tân; Lễ tân thấy và báo đã xem. */
class OwnerFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_chu_nhap_giay_to_va_giao_viec_cho_le_tan(): void
    {
        $chu = $this->userWithRole(Roles::CHU);
        $lan = $this->userWithRole(Roles::LE_TAN);
        $this->actingAs($chu);

        Livewire::test(CreateDocument::class)
            ->fillForm([
                'name' => 'Giấy phép hoạt động KCB',
                'type' => 'giay_phep_hoat_dong',
                'issuer' => 'Sở Y tế',
                'issued_on' => '2025-01-15',
                'expires_on' => '2027-01-15',
                'owner_id' => $chu->id,
                'topic' => 'clinic-admin/legal-and-compliance',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $doc = Document::sole();
        $this->assertSame('2027-01-15', $doc->expires_on->toDateString());
        $this->assertSame([90, 30, 7], $doc->remind_days);

        Livewire::test(CreateTask::class)
            ->fillForm([
                'title' => 'Gia hạn giấy phép',
                'assignees' => [$lan->id],
                'due_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'topic' => 'clinic-admin/legal-and-compliance',
                'urgency' => 'cao',
                'kind' => 'dinh_ky',
                'recurrence' => 'nam',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $task = Task::sole();
        $this->assertSame($chu->id, $task->assigned_by);
        $this->assertTrue($task->isAssignedTo($lan));
        $this->assertSame('tao', $task->logs()->first()->action);

        $this->actingAs($lan);
        Livewire::test(ListTasks::class)
            ->assertCanSeeTableRecords([$task])
            ->callTableAction('ack', $task);
        $this->assertSame(TaskStatus::DaXem, $task->fresh()->status);
        $this->assertDatabaseHas('task_logs', ['task_id' => $task->id, 'action' => 'ack', 'user_id' => $lan->id, 'via' => 'app']);
    }

    public function test_viec_dinh_ky_xong_tao_lan_ke_tiep(): void
    {
        $chu = $this->userWithRole(Roles::CHU);
        $lan = $this->userWithRole(Roles::LE_TAN);
        $task = Task::factory()->create(['kind' => 'dinh_ky', 'recurrence' => 'thang', 'due_at' => '2026-01-31 17:00:00']);
        $task->assignees()->attach($lan);

        $this->actingAs($lan);
        Livewire::test(ListTasks::class)->callTableAction('done', $task);

        $next = Task::where('parent_id', $task->id)->sole();
        $this->assertSame('2026-02-28 17:00', $next->due_at->format('Y-m-d H:i'));
        $this->assertTrue($next->isAssignedTo($lan));
        $this->assertSame(TaskStatus::Moi, $next->status);
    }
}
