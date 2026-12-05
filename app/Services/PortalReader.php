<?php

namespace App\Services;

use App\Models\PatientViewLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cửa DUY NHẤT đọc dữ liệu BN từ kết nối `portal` (chỉ đọc, ADR-002). Mỗi lần đọc → ghi 1 dòng patient_view_logs.
 * Không nơi nào khác được gọi DB::connection('portal').
 */
class PortalReader
{
    public const TZ = 'Asia/Ho_Chi_Minh';

    /**
     * Lịch hẹn 1 ngày (giờ VN) từ view portal.lich_hen.
     *
     * @return Collection<int, object{gio_bat_dau: string, gio_ket_thuc: string, ma_bn: ?string, ten_bn: ?string, loai_hen: ?string, bac_si: ?string, trang_thai: ?string}>
     */
    public function lichHen(User $user, CarbonImmutable $ngay): Collection
    {
        $from = $ngay->setTimezone(self::TZ)->startOfDay();

        $rows = DB::connection('portal')
            ->table('portal.lich_hen')
            ->select(['gio_bat_dau', 'gio_ket_thuc', 'ma_bn', 'ten_bn', 'loai_hen', 'bac_si', 'trang_thai'])
            ->where('gio_bat_dau', '>=', $from->toIso8601String())
            ->where('gio_bat_dau', '<', $from->addDay()->toIso8601String())
            ->orderBy('gio_bat_dau')
            ->limit(500)
            ->get();

        $this->audit($user, 'portal.lich_hen', ['ngay' => $from->toDateString()], $rows->count());

        return $rows;
    }

    private function audit(User $user, string $source, array $filters, int $rowCount): void
    {
        $request = request();

        PatientViewLog::create([
            'user_id' => $user->id,
            'user_email' => $user->email,
            'source' => $source,
            'action' => 'xem',
            'filters' => $filters,
            'row_count' => $rowCount,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
        ]);
    }
}
