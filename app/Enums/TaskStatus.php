<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TaskStatus: string implements HasColor, HasLabel
{
    case Moi = 'moi';
    case DaXem = 'da_xem';
    case DangLam = 'dang_lam';
    case Xong = 'xong';
    case Huy = 'huy';

    public function getLabel(): string
    {
        return match ($this) {
            self::Moi => 'Mới',
            self::DaXem => 'Đã xem',
            self::DangLam => 'Đang làm',
            self::Xong => 'Xong',
            self::Huy => 'Huỷ',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Moi => 'info',
            self::DaXem => 'gray',
            self::DangLam => 'warning',
            self::Xong => 'success',
            self::Huy => 'danger',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Xong, self::Huy], true);
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::Moi->value, self::DaXem->value, self::DangLam->value];
    }
}
