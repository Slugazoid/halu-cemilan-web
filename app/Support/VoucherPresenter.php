<?php

namespace App\Support;

use App\Enums\DiscountType;
use App\Models\PromoCode;

/** Menyiapkan teks kartu voucher di halaman Promo sesuai desain Figma. */
final class VoucherPresenter
{
    /** @return array{code: string, amount: string, unit: string, description: string, note: ?string} */
    public static function make(PromoCode $promo): array
    {
        $percent = $promo->type === DiscountType::Percent;
        $parts = [];

        if ($percent) {
            $parts[] = 'Diskon '.$promo->value.'%'.($promo->max_discount ? ' (maks. '.self::rp($promo->max_discount).')' : '');
        } else {
            $parts[] = 'Potongan '.self::rp($promo->value);
        }

        if ($promo->min_spend) {
            $parts[] = 'min. belanja '.self::rp($promo->min_spend);
        }

        return [
            'code' => $promo->code,
            'amount' => $percent ? $promo->value.'%' : self::short($promo->value),
            'unit' => $percent ? 'diskon' : 'potongan',
            'description' => implode(', ', $parts),
            'note' => $promo->new_customers_only ? 'Untuk pelanggan baru' : null,
        ];
    }

    private static function rp(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /** 5000 → "Rp5rb", 12500 → "Rp12,5rb", 1500000 → "Rp1,5jt". */
    private static function short(int $amount): string
    {
        if ($amount >= 1_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', ''), '0'), ',').'jt';
        }

        if ($amount >= 1000) {
            return 'Rp'.rtrim(rtrim(number_format($amount / 1000, 1, ',', ''), '0'), ',').'rb';
        }

        return self::rp($amount);
    }
}
