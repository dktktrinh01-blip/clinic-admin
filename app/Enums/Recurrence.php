<?php

namespace App\Enums;

use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;

enum Recurrence: string implements HasLabel
{
    case Ngay = 'ngay';
    case Tuan = 'tuan';
    case Thang = 'thang';
    case Quy = 'quy';
    case Nam = 'nam';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ngay => 'Hằng ngày',
            self::Tuan => 'Hằng tuần',
            self::Thang => 'Hằng tháng',
            self::Quy => 'Hằng quý',
            self::Nam => 'Hằng năm',
        };
    }

    /** Hạn lần kế tiếp (không tràn tháng: 31/01 + 1 tháng = 28/02). */
    public function next(CarbonInterface $from): CarbonInterface
    {
        return match ($this) {
            self::Ngay => $from->copy()->addDay(),
            self::Tuan => $from->copy()->addWeek(),
            self::Thang => $from->copy()->addMonthNoOverflow(),
            self::Quy => $from->copy()->addMonthsNoOverflow(3),
            self::Nam => $from->copy()->addYearNoOverflow(),
        };
    }
}
