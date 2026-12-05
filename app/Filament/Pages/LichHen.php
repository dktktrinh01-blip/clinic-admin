<?php

namespace App\Filament\Pages;

use App\Services\PortalReader;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Trang thử đọc dữ liệu app nha khoa (ADR-002): view portal.lich_hen theo ngày – tên BN đã che, chỉ đọc.
 * Quyền `lich_hen.view` (Chủ luôn có; Lễ tân bật sẵn; vai trò khác Chủ tick). Mỗi lần tải dữ liệu → patient_view_logs.
 */
class LichHen extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Lịch hẹn';

    protected static ?string $title = 'Lịch hẹn (từ app nha khoa)';

    protected static ?string $slug = 'lich-hen';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.lich-hen';

    public string $ngay = '';

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('lich_hen.view');
    }

    public function mount(): void
    {
        $this->ngay = CarbonImmutable::now(PortalReader::TZ)->toDateString();
    }

    public function doiNgay(int $soNgay): void
    {
        $this->ngay = $this->ngayDangXem()->addDays($soNgay)->toDateString();
    }

    public function homNay(): void
    {
        $this->ngay = CarbonImmutable::now(PortalReader::TZ)->toDateString();
    }

    protected function getViewData(): array
    {
        $ngay = $this->ngayDangXem();
        $this->ngay = $ngay->toDateString();

        try {
            $rows = app(PortalReader::class)->lichHen(Auth::user(), $ngay);
            $error = null;
        } catch (Throwable $e) {
            report($e);
            $rows = collect();
            $error = 'Không đọc được dữ liệu từ app nha khoa (kết nối portal). Báo phiên hạ tầng.';
        }

        return ['rows' => $rows, 'error' => $error, 'ngayHienThi' => $ngay->format('d/m/Y')];
    }

    private function ngayDangXem(): CarbonImmutable
    {
        try {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->ngay)
                ? CarbonImmutable::createFromFormat('!Y-m-d', $this->ngay, PortalReader::TZ)
                : CarbonImmutable::now(PortalReader::TZ)->startOfDay();
        } catch (Throwable) {
            return CarbonImmutable::now(PortalReader::TZ)->startOfDay();
        }
    }
}
