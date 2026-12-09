<?php

namespace App\Support;

use App\Enums\DiscountType;
use App\Models\MenuItem;
use App\Services\MenuPricingService;

/**
 * Menyiapkan data kartu produk sesuai desain Figma: chip berat, "N rasa",
 * harga "Mulai", harga coret, dan pita diskon/bundling. Menu harus dimuat
 * dengan optionGroups.options, discounts, dan category.discounts.
 */
final class MenuCardPresenter
{
    public const BUNDLING_CATEGORY = 'Paket bundling';

    /** Label berat: 500 → "500 g", 1000 → "1 kg", 1500 → "1,5 kg". */
    public static function weightLabel(int $grams): string
    {
        if ($grams >= 1000 && $grams % 100 === 0) {
            return rtrim(rtrim(number_format($grams / 1000, 1, ',', ''), '0'), ',').' kg';
        }

        return $grams.' g';
    }

    /** @return array<string, mixed> */
    public static function make(MenuItem $item, MenuPricingService $pricing): array
    {
        $groups = $item->optionGroups;
        $sizeGroup = $groups->first(fn ($group) => strcasecmp($group->name, 'Ukuran') === 0);
        $flavorGroup = $groups->first(fn ($group) => strcasecmp($group->name, 'Rasa') === 0);

        $weights = $sizeGroup && $sizeGroup->options->isNotEmpty()
            ? $sizeGroup->options->map(fn ($option) => $item->weight_grams + $option->extra_weight_grams)->unique()->values()->all()
            : [$item->weight_grams];

        $bundling = $item->category?->name === self::BUNDLING_CATEGORY;
        $flavors = $flavorGroup ? $flavorGroup->options->pluck('name')->all() : [];
        $card = $pricing->cardPricing($item);

        $maxExtra = $groups->sum(fn ($group) => (int) $group->options->max('extra_price'));
        $minExtra = $groups->sum(fn ($group) => (int) $group->options->min('extra_price'));
        $hasDiscount = $card['unit_price'] < $card['base_price'];
        $percent = null;

        if ($hasDiscount) {
            $discount = $item->discounts->concat($item->category?->discounts ?? [])->firstWhere('id', $card['discount_id']);
            $percent = $discount && $discount->type === DiscountType::Percent ? $discount->value : null;
        }

        return [
            'item' => $item,
            'category' => $item->category?->name ?? '',
            'type' => $bundling ? 'bundling' : 'satuan',
            'weights' => array_map(self::weightLabel(...), $weights),
            'flavor_count' => $bundling ? 0 : count($flavors),
            'flavors' => $flavors,
            'unit_price' => $card['unit_price'],
            'base_price' => $card['base_price'],
            'min_price' => $card['unit_price'] + $minExtra,
            'max_price' => $card['unit_price'] + $maxExtra,
            'was_price' => $hasDiscount ? $card['base_price'] + $minExtra : null,
            'from' => $maxExtra > $minExtra,
            'has_discount' => $hasDiscount,
            'percent' => $percent,
            'badge' => $card['badge'],
            'has_options' => $groups->isNotEmpty(),
            'search' => mb_strtolower(implode(' ', [$item->name, $item->description, $item->category?->name, implode(' ', $flavors)])),
        ];
    }
}
