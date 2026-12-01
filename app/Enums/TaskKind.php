<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TaskKind: string implements HasLabel
{
    case DotXuat = 'dot_xuat';
    case DinhKy = 'dinh_ky';

    public function getLabel(): string
    {
        return match ($this) {
            self::DotXuat => 'Đột xuất',
            self::DinhKy => 'Định kỳ',
        };
    }
}
