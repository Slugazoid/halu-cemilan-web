<?php

namespace App\Services;

use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Discount;
use App\Models\MenuItem;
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

        return min($basePrice, max(100, intdiv($price, 100) * 100));
    }
}
