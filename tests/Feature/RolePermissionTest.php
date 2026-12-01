<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Filament\Resources\Tasks\Pages\ViewTask;
use App\Models\Task;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_tan_chi_thay_viec_cua_minh(): void
    {
        $chu = $this->userWithRole(Roles::CHU);
        $lan = $this->userWithRole(Roles::LE_TAN);
        $hoa = $this->userWithRole(Roles::LE_TAN);

        $mine = Task::factory()->create(['assigned_by' => $chu->id]);
        $mine->assignees()->attach($lan);
        $other = Task::factory()->create(['assigned_by' => $chu->id]);
        $other->assignees()->attach($hoa);

        $this->actingAs($lan);
        Livewire::test(ListTasks::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);

        $this->get('/admin/tasks/'.$mine->id)->assertOk();
        $this->get('/admin/tasks/'.$other->id)->assertNotFound(); // lọc khỏi truy vấn → 404
        $this->get('/admin/tasks/create')->assertForbidden();
        $this->get('/admin/tasks/'.$mine->id.'/edit')->assertForbidden();
    }

    /** Lễ tân / Bác sĩ / Phụ tá: chỉ thấy + đổi trạng thái việc của chính mình (ADR-001 bổ sung 01/12). */
    public function test_nhan_vien_chi_doi_trang_thai_viec_cua_minh(): void
    {
        $chu = $this->userWithRole(Roles::CHU);
        foreach ([Roles::LE_TAN, Roles::BAC_SI, Roles::PHU_TA] as $role) {
            $me = $this->userWithRole($role);
            $peer = $this->userWithRole($role);
            $mine = Task::factory()->create(['assigned_by' => $chu->id]);
            $mine->assignees()->attach($me);
            $other = Task::factory()->create(['assigned_by' => $chu->id]);
            $other->assignees()->attach($peer);

            $this->assertTrue($me->can('changeStatus', $mine), $role);
            $this->assertFalse($me->can('changeStatus', $other), $role);
            $this->assertFalse($me->can('view', $other), $role);

            $this->actingAs($me);
            Livewire::test(ListTasks::class)
                ->assertCanNotSeeTableRecords([$other])
                ->assertTableActionVisible('done', $mine)
                ->callTableAction('ack', $mine);
            $this->assertSame(TaskStatus::DaXem, $mine->fresh()->status, $role);

            Livewire::test(ViewTask::class, ['record' => $mine->getRouteKey()])
                ->assertActionVisible('done')
                ->callAction('done');
            $this->assertSame(TaskStatus::Xong, $mine->fresh()->status, $role);

            // việc người khác: không mở được trang xem → không có nút đổi trạng thái
            $this->get('/admin/tasks/'.$other->id)->assertNotFound();
            $this->assertSame(TaskStatus::Moi, $other->fresh()->status, $role);
            $this->assertDatabaseMissing('task_logs', ['task_id' => $other->id, 'user_id' => $me->id]);
        }
    }

    public function test_le_tan_khong_vao_giay_to_tai_khoan_phan_quyen(): void
    {
        $this->actingAs($this->userWithRole(Roles::LE_TAN));

        $this->get('/admin/documents')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/recipients')->assertForbidden();
        $this->get('/admin')->assertOk();
    }

    public function test_thu_ky_mac_dinh_thay_moi_viec_nhung_khong_vao_phan_chi_chu(): void
    {
        $tk = $this->userWithRole(Roles::THU_KY);
        $lan = $this->userWithRole(Roles::LE_TAN);
        $t = Task::factory()->create();
        $t->assignees()->attach($lan);

        $this->actingAs($tk);
        Livewire::test(ListTasks::class)->assertCanSeeTableRecords([$t]);
        $this->get('/admin/tasks/create')->assertOk();
        $this->get('/admin/documents')->assertForbidden(); // Chủ chưa tick
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();

        // Chủ tick thêm quyền giấy tờ → vào được
        $tk->roles->first()->givePermissionTo('documents.view');
        $this->get('/admin/documents')->assertOk();
    }

    public function test_chu_vao_duoc_moi_trang(): void
    {
        $this->actingAs($this->userWithRole(Roles::CHU));
        foreach (['/admin', '/admin/tasks', '/admin/documents', '/admin/recipients', '/admin/recipient-groups', '/admin/users', '/admin/roles', '/admin/thong-bao'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_tai_khoan_khoa_khong_vao_duoc(): void
    {
        $this->actingAs($this->userWithRole(Roles::CHU, ['is_active' => false]));
        $this->get('/admin')->assertForbidden();
    }
}
