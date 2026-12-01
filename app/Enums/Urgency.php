<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Urgency: string implements HasColor, HasLabel
{
    case Thap = 'thap';
    case Thuong = 'thuong';
    case Cao = 'cao';
    case Khan = 'khan';

    public function getLabel(): string
    {
        return match ($this) {
            self::Thap => 'Thấp',
            self::Thuong => 'Thường',
            self::Cao => 'Cao',
            self::Khan => 'Khẩn',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Thap => 'gray',
            self::Thuong => 'info',
            self::Cao => 'warning',
            self::Khan => 'danger',
        };
    }
}
