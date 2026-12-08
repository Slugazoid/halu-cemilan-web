<?php

namespace App\Support;

use App\Models\Order;

/**
 * Kode pesanan berurutan HC-0001, HC-0002, … (BR-22).
 * Panggil di dalam transaksi pembuatan pesanan; tabrakan kode ditangani pemanggil lewat unique index.
 */
final class OrderCode
{
    public static function next(): string
    {
        $last = Order::query()->lockForUpdate()->where('code', 'like', 'HC-%')->orderByDesc('id')->value('code');
        $number = $last !== null && preg_match('/^HC-(\d+)$/', $last, $matches) ? (int) $matches[1] : 0;

        return sprintf('HC-%04d', $number + 1);
    }
}
