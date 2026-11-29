<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Ordered = 'dipesan';
    case Processing = 'diproses';
    case Shipped = 'dikirim';
    case Completed = 'selesai';
    case Cancelled = 'batal';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
