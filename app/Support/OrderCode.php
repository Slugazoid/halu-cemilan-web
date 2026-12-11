<?php

namespace App\Support;

use App\Models\Order;
use App\Models\StoreSetting;
use Carbon\CarbonInterface;

/**
 * Kode pesanan {awalan}-YYMMDD-0001, … (nomor urut per hari, mengikuti desain Figma). Awalan dari Pengaturan toko, bawaan HLU.
 * Pesanan lama berkode HC-xxxx tetap valid. Panggil di dalam transaksi pembuatan pesanan;
 * tabrakan kode ditangani pemanggil lewat unique index.
 */
final class OrderCode
{
    public static function next(?CarbonInterface $at = null): string
    {
        $store = StoreSetting::query()->first();
        $label = $store !== null && preg_match('/^[A-Z]{2,3}$/', (string) $store->order_code_prefix) ? $store->order_code_prefix : 'HLU';
        $prefix = $label.'-'.($at ?? now())->format('ymd').'-';
        $last = Order::query()->lockForUpdate()->where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $number = $last !== null && preg_match('/-(\d+)$/', $last, $matches) ? (int) $matches[1] : 0;

        return sprintf('%s%04d', $prefix, $number + 1);
    }
}
