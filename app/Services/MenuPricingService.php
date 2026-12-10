<?php

namespace App\Services;

use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class MenuPricingService
{
    /**
     * Eager-load discounts and category.discounts when calculating a collection of menus.
     * All amounts are integer Rupiah; variant extras are added after the menu discount.
     *
     * @return array{base_price: int, unit_price: int, options_extra: int, total_price: int, discount_id: ?int, savings: int}
     */
    public function calculate(MenuItem $menu, int $optionsExtra = 0, ?CarbonInterface $at = null): array
    {
        if ($optionsExtra < 0) {
            throw new InvalidArgumentException('Tambahan harga varian tidak boleh negatif.');
        }

        $at ??= now();
        $menu->loadMissing('discounts', 'category.discounts');
        $price = $menu->price;
        $discountId = null;
        $discounts = $menu->discounts->concat($menu->category?->discounts ?? [])->unique('id')->sortBy('id');

        foreach ($discounts as $discount) {
            if ($discount->status($at) !== DiscountStatus::Active) {
                continue;
            }

            $candidate = $this->discountedPrice($menu->price, $discount);

            if ($candidate < $price) {
                $price = $candidate;
                $discountId = $discount->id;
            }
        }

        return [
            'base_price' => $menu->price,
            'unit_price' => $price,
            'options_extra' => $optionsExtra,
            'total_price' => $price + $optionsExtra,
            'discount_id' => $discountId,
            'savings' => $menu->price - $price,
        ];
    }

    /**
     * Ringkasan harga & badge diskon untuk kartu dan detail menu publik (FR-82).
     *
     * `ends_at` = akhir promo yang sedang berlaku (null bila tanpa promo atau tanpa batas waktu).
     *
     * @return array{base_price: int, unit_price: int, discount_id: ?int, savings: int, badge: ?string, ends_at: ?CarbonInterface}
     */
    public function cardPricing(MenuItem $menu, ?CarbonInterface $at = null): array
    {
        $pricing = $this->calculate($menu, 0, $at);
        $badge = null;
        $endsAt = null;

        if ($pricing['discount_id'] !== null && $pricing['unit_price'] < $menu->price) {
            $discount = $menu->discounts
                ->concat($menu->category?->discounts ?? [])
                ->firstWhere('id', $pricing['discount_id']);

            if ($discount !== null) {
                $endsAt = $discount->ends_at;
                $badge = $discount->type === DiscountType::Percent
                    ? "-{$discount->value}%"
                    : 'Hemat '.Rupiah::format($pricing['savings']);
            }
        }

        return [
            'base_price' => $pricing['base_price'],
            'unit_price' => $pricing['unit_price'],
            'discount_id' => $pricing['discount_id'],
            'savings' => $pricing['savings'],
            'badge' => $badge,
            'ends_at' => $endsAt,
        ];
    }

    public function discountedPrice(int $basePrice, Discount $discount): int
    {
        if ($discount->value < 1
            || ($discount->type === DiscountType::Percent && $discount->value > 90)
            || ($discount->type === DiscountType::Fixed && $discount->value >= $basePrice)) {
            return $basePrice;
        }

        $price = $discount->type === DiscountType::Percent
            ? intdiv($basePrice * (100 - $discount->value), 100)
            : $basePrice - $discount->value;

        // Harga berakhiran 99 (Rp34.999) tetap berakhiran 99 setelah diskon, sesuai desain Figma.
        if ($basePrice % 100 === 99) {
            return min($basePrice, max(99, intdiv($price + 1, 100) * 100 - 1));
        }

        return min($basePrice, max(100, intdiv($price, 100) * 100));
    }
}
