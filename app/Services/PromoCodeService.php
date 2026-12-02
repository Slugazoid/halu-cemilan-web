<?php

namespace App\Services;

use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PromoCode;
use App\Support\PhoneNumber;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PromoCodeService
{
    /** Read-only preview. Subtotal must already include menu discounts. */
    public function validate(string $code, int $subtotal, string $phone, ?CarbonInterface $at = null, ?Customer $customer = null): array
    {
        return $this->evaluate(PromoCode::query()->where('code', strtoupper(trim($code)))->first(), $subtotal, $phone, $at ?? now(), customer: $customer);
    }

    /** Call inside checkout's order-creation transaction; failure must roll back that order. */
    public function applyToOrder(string $code, Order $order): array
    {
        return DB::transaction(function () use ($code, $order): array {
            $promo = PromoCode::query()->where('code', strtoupper(trim($code)))->lockForUpdate()->first();
            $saved = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($saved->promo_code_id !== null) {
                return $promo !== null && $saved->promo_code_id === $promo->id
                    ? ['valid' => true, 'promo_code_id' => $promo->id, 'discount' => $saved->promo_discount, 'reason' => null]
                    : $this->rejected('Pesanan sudah memakai kode promo lain.');
            }
            $result = $this->evaluate($promo, $saved->subtotal, $saved->customer_phone, now(), $saved->id, $saved->customer);
            if (! $result['valid']) {
                return $result;
            }
            $saved->update(['promo_code_id' => $promo->id, 'promo_code' => $promo->code,
                'promo_discount' => $result['discount'], 'total_estimate' => max(0, $saved->subtotal - $result['discount'])]);
            $promo->increment('used_count');

            return $result;
        });
    }

    private function evaluate(?PromoCode $promo, int $subtotal, string $phone, CarbonInterface $at, ?int $excludeOrderId = null, ?Customer $customer = null): array
    {
        if ($promo === null) {
            return $this->rejected('Kode promo tidak ditemukan.');
        }
        $phone = PhoneNumber::normalize($phone);
        if ($phone === null) {
            return $this->rejected('Nomor WhatsApp tidak valid.');
        }
        if ($subtotal < 0) {
            return $this->rejected('Subtotal tidak valid.');
        }
        if ($promo->status($at) !== DiscountStatus::Active) {
            return $this->rejected(match ($promo->status($at)) {
                DiscountStatus::Scheduled => 'Kode promo belum berlaku.',
                DiscountStatus::Expired => 'Kode promo sudah kedaluwarsa.',
                default => 'Kode promo tidak aktif.',
            });
        }
        if ($subtotal < ($promo->min_spend ?? 0)) {
            return $this->rejected('Minimal belanja '.Rupiah::format($promo->min_spend).'.');
        }
        if ($promo->quota !== null && $promo->used_count >= $promo->quota) {
            return $this->rejected('Kuota kode promo sudah habis.');
        }
        $history = Order::query()->where('customer_phone', $phone)
            ->when($excludeOrderId !== null, fn ($query) => $query->where('id', '!=', $excludeOrderId));
        if ($promo->new_customers_only) {
            if (! config('features.customer_accounts')) {
                return $this->rejected('Promo pelanggan baru belum tersedia karena fitur akun pelanggan belum aktif.');
            }
            if ($customer === null || ! Customer::query()->whereKey($customer->id)->where('is_active', true)->exists()) {
                return $this->rejected('Masuk dengan akun pelanggan untuk memakai kode ini.');
            }
            $accountOrders = $customer->orders()->when($excludeOrderId !== null, fn ($query) => $query->where('id', '!=', $excludeOrderId));
            if ($accountOrders->exists()) {
                return $this->rejected('Kode promo hanya untuk akun yang belum pernah memesan.');
            }
        }
        if ((clone $history)->where('promo_code_id', $promo->id)->count() >= $promo->per_customer_limit) {
            return $this->rejected('Batas pemakaian kode promo untuk nomor WhatsApp ini sudah tercapai.');
        }
        if ($promo->value < 1 || ($promo->type === DiscountType::Percent && ($promo->value > 100 || ! $promo->max_discount))) {
            return $this->rejected('Pengaturan potongan kode promo tidak valid.');
        }
        $discount = $promo->type === DiscountType::Percent
            ? min(intdiv($subtotal * $promo->value, 100), $promo->max_discount) : $promo->value;

        return ['valid' => true, 'promo_code_id' => $promo->id, 'discount' => min($subtotal, $discount), 'reason' => null];
    }

    private function rejected(string $reason): array
    {
        return ['valid' => false, 'promo_code_id' => null, 'discount' => 0, 'reason' => $reason];
    }
}
