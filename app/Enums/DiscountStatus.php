<?php

namespace App\Enums;

enum DiscountStatus: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Expired = 'expired';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Active => 'Aktif',
            self::Expired => 'Berakhir',
            self::Inactive => 'Nonaktif',
        };
    }
}
