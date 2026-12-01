<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasLabel
{
    case GiayPhepHoatDong = 'giay_phep_hoat_dong';
    case ChungChiHanhNghe = 'chung_chi_hanh_nghe';
    case DangKyKinhDoanh = 'dang_ky_kinh_doanh';
    case PhongChayChuaChay = 'pccc';
    case AnToanBucXa = 'an_toan_buc_xa';
    case MoiTruong = 'moi_truong';
    case HopDong = 'hop_dong';
    case BaoHiem = 'bao_hiem';
    case KiemDinhThietBi = 'kiem_dinh_thiet_bi';
    case Khac = 'khac';

    public function getLabel(): string
    {
        return match ($this) {
            self::GiayPhepHoatDong => 'Giấy phép hoạt động',
            self::ChungChiHanhNghe => 'Chứng chỉ hành nghề',
            self::DangKyKinhDoanh => 'Đăng ký kinh doanh',
            self::PhongChayChuaChay => 'PCCC',
            self::AnToanBucXa => 'An toàn bức xạ',
            self::MoiTruong => 'Môi trường / rác thải y tế',
            self::HopDong => 'Hợp đồng',
            self::BaoHiem => 'Bảo hiểm',
            self::KiemDinhThietBi => 'Kiểm định thiết bị',
            self::Khac => 'Khác',
        };
    }

    /** Nhận cả mã lẫn nhãn (nhập CSV). */
    public static function fromInput(?string $value): ?self
    {
        $v = mb_strtolower(trim((string) $value));
        if ($v === '') {
            return null;
        }
        foreach (self::cases() as $case) {
            if ($case->value === $v || mb_strtolower($case->getLabel()) === $v) {
                return $case;
            }
        }

        return null;
    }
}
