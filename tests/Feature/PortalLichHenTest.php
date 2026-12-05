<?php

namespace Tests\Feature;

use App\Filament\Pages\LichHen;
use App\Models\PatientViewLog;
use App\Support\Roles;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/**
 * ADR-002: trang thử đọc portal.lich_hen (DB GIẢ nhakhoa_portal_dev – docker/postgres/20-portal-dev.sql),
 * quyền theo vai trò, nhật ký xem BN chỉ thêm, kết nối portal chỉ đọc.
 */
class PortalLichHenTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_tan_xem_lich_hen_hom_nay_va_ghi_nhat_ky(): void
    {
        $lan = $this->userWithRole(Roles::LE_TAN);

        $this->actingAs($lan)->get('/admin/lich-hen')
            ->assertOk()
            ->assertSee('N. Văn An')
            ->assertSee('BN000002')
            ->assertSee('(lịch nội bộ)')
            ->assertDontSee('P. Thu Dung'); // ngày mai

        $log = PatientViewLog::sole();
        $this->assertSame($lan->id, $log->user_id);
        $this->assertSame('portal.lich_hen', $log->source);
        $this->assertSame(['ngay' => CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString()], $log->filters);
        $this->assertSame(4, $log->row_count);
        $this->assertSame('127.0.0.1', $log->ip_address);
    }

    public function test_doi_ngay_moi_lan_deu_ghi_nhat_ky(): void
    {
        $this->actingAs($this->userWithRole(Roles::LE_TAN));
        $mai = CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay()->toDateString();

        Livewire::test(LichHen::class)
            ->assertSee('N. Văn An')
            ->set('ngay', $mai)
            ->assertSee('P. Thu Dung')
            ->assertDontSee('N. Văn An');

        $this->assertSame(2, PatientViewLog::count());
        $this->assertSame(['ngay' => $mai], PatientViewLog::latest('id')->first()->filters);
    }

    public function test_quyen_theo_vai_tro(): void
    {
        $this->actingAs($this->userWithRole(Roles::CHU))->get('/admin/lich-hen')->assertOk()->assertSee('T. Thị Bình');
        $this->actingAs($this->userWithRole(Roles::BAC_SI))->get('/admin/lich-hen')->assertForbidden();
        $this->actingAs($this->userWithRole(Roles::PHU_TA))->get('/admin/lich-hen')->assertForbidden();
        $this->actingAs($this->userWithRole(Roles::THU_KY))->get('/admin/lich-hen')->assertForbidden();
        $this->assertSame(1, PatientViewLog::count()); // chỉ lần Chủ xem
    }

    public function test_nhat_ky_chi_chu_xem_va_khong_sua_xoa_duoc(): void
    {
        $chu = $this->userWithRole(Roles::CHU);
        $this->actingAs($chu)->get('/admin/lich-hen')->assertOk();
        $log = PatientViewLog::sole();

        $this->actingAs($chu)->get('/admin/nhat-ky-xem-bn')->assertOk()->assertSee('portal.lich_hen');
        $this->actingAs($this->userWithRole(Roles::LE_TAN))->get('/admin/nhat-ky-xem-bn')->assertForbidden();

        $this->assertThrows(fn () => $log->update(['row_count' => 0]), LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
        // Mức DB: trigger chặn cả khi đi vòng model
        $this->assertThrows(fn () => DB::transaction(fn () => DB::table('patient_view_logs')->delete()), QueryException::class);
        $this->assertThrows(fn () => DB::transaction(fn () => DB::table('patient_view_logs')->update(['row_count' => 0])), QueryException::class);
        $this->assertSame(1, PatientViewLog::count());
    }

    public function test_ket_noi_portal_chi_doc(): void
    {
        $portal = DB::connection('portal');
        $this->assertSame(7, $portal->table('portal.lich_hen')->count()); // dòng quá 30 ngày bị view loại
        $this->assertThrows(fn () => $portal->statement('CREATE TABLE portal.thu (id int)'), QueryException::class);
        $this->assertThrows(fn () => $portal->table('gia.lich_hen_mau')->count(), QueryException::class);
    }
}
