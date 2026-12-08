<?php

namespace App\Exceptions;

use RuntimeException;

/** Menu/harga/promo berubah sejak keranjang dibuat; pelanggan harus menyetujui sebelum pesanan disimpan (BR-25). */
class CheckoutNeedsApproval extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $review
     * @param  list<array{type: string, message: string}>  $changes
     */
    public function __construct(public readonly array $review, public readonly array $changes)
    {
        parent::__construct('Ada perubahan pada menu atau kode promo.');
    }
}
