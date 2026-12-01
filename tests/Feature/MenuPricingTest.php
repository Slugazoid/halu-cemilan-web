<?php

namespace Tests\Feature;

use App\Enums\DiscountStatus;
use App\Models\Category;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Services\MenuPricingService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuPricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function menu(int $price = 12550): MenuItem
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);

        return $category->menuItems()->create(['name' => 'Basreng', 'slug' => 'basreng', 'price' => $price, 'weight_grams' => 100]);
    }

    private function discount(array $attributes = []): Discount
    {
        return Discount::query()->create(array_replace([
            'name' => 'Promo', 'type' => 'percent', 'value' => 10,
            'starts_at' => now()->subDay(), 'ends_at' => null, 'is_active' => true,
        ], $attributes));
    }

    public static function prices(): array
    {
        return [
            'percent rounds down' => [12550, 'percent', 10, 11200],
            'nominal rounds down' => [12550, 'fixed', 500, 12000],
            'minimum hundred' => [500, 'percent', 90, 100],
            'one percent' => [10000, 'percent', 1, 9900],
            'nominal below price' => [1000, 'fixed', 999, 100],
        ];
    }

    #[DataProvider('prices')]
    public function test_discounted_menu_price_rounds_down_without_discounting_variant_extras(int $base, string $type, int $value, int $expected): void
    {
        $this->freezeTime();
        $menu = $this->menu($base);
        $discount = $this->discount(['type' => $type, 'value' => $value]);
        $menu->discounts()->attach($discount);

        $price = app(MenuPricingService::class)->calculate($menu, 1500);

        $this->assertSame($expected, $price['unit_price']);
        $this->assertSame($expected + 1500, $price['total_price']);
        $this->assertSame(1500, $price['options_extra']);
        $this->assertSame($discount->id, $price['discount_id']);
    }

    public function test_largest_menu_or_category_discount_wins_without_stacking(): void
    {
        $this->freezeTime();
        $menu = $this->menu(20000);
        $menuDiscount = $this->discount(['value' => 10]);
        $categoryDiscount = $this->discount(['type' => 'fixed', 'value' => 5000]);
        $menu->discounts()->attach($menuDiscount);
        $menu->category->discounts()->attach($categoryDiscount);

        $price = app(MenuPricingService::class)->calculate($menu);

        $this->assertSame(15000, $price['unit_price']);
        $this->assertSame(5000, $price['savings']);
        $this->assertSame($categoryDiscount->id, $price['discount_id']);
    }

    public function test_pricing_uses_the_time_of_calculation_and_end_time_is_exclusive(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $menu = $this->menu(20000);
        $discount = $this->discount(['starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        $menu->discounts()->attach($discount);
        $service = app(MenuPricingService::class);

        $this->assertSame(20000, $service->calculate($menu)['unit_price']);
        $this->travelTo('2026-12-01 11:00:00');
        $this->assertSame(18000, $service->calculate($menu)['unit_price']);
        $this->travelTo('2026-12-01 12:00:00');
        $this->assertSame(20000, $service->calculate($menu)['unit_price']);
        $this->assertSame(0, Discount::query()->activeAt(now())->count());
    }

    public function test_inactive_unrelated_and_invalid_nominal_discounts_do_not_change_the_price(): void
    {
        $this->freezeTime();
        $menu = $this->menu(1000);
        $inactive = $this->discount(['value' => 90, 'is_active' => false]);
        $invalid = $this->discount(['type' => 'fixed', 'value' => 1000]);
        $this->discount(['value' => 90]);
        $menu->discounts()->attach([$inactive->id, $invalid->id]);

        $price = app(MenuPricingService::class)->calculate($menu);

        $this->assertSame(1000, $price['unit_price']);
        $this->assertNull($price['discount_id']);
    }

    public function test_category_discount_applies_to_a_menu_added_after_the_discount(): void
    {
        $this->freezeTime();
        $menu = $this->menu(10000);
        $discount = $this->discount(['value' => 20]);
        $menu->category->discounts()->attach($discount);
        $newMenu = $menu->category->menuItems()->create(['name' => 'Usus', 'slug' => 'usus', 'price' => 15000, 'weight_grams' => 100]);

        $this->assertSame(12000, app(MenuPricingService::class)->calculate($newMenu)['unit_price']);
    }

    public function test_pricing_reuses_eager_loaded_discounts_without_additional_queries(): void
    {
        $this->freezeTime();
        $menu = $this->menu();
        $menu->discounts()->attach($this->discount());
        $menus = MenuItem::query()->with('discounts', 'category.discounts')->get();
        DB::enableQueryLog();
        DB::flushQueryLog();

        foreach ($menus as $item) {
            app(MenuPricingService::class)->calculate($item);
        }

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_statuses_distinguish_disabled_scheduled_active_and_expired_discounts(): void
    {
        $this->freezeTime();
        $this->assertSame(DiscountStatus::Inactive, $this->discount(['is_active' => false])->status());
        $this->assertSame(DiscountStatus::Scheduled, $this->discount(['starts_at' => now()->addDay()])->status());
        $this->assertSame(DiscountStatus::Active, $this->discount()->status());
        $this->assertSame(DiscountStatus::Expired, $this->discount(['ends_at' => now()])->status());
    }

    public function test_negative_variant_extra_is_rejected(): void
    {
        $menu = $this->menu();
        $this->expectException(\InvalidArgumentException::class);

        app(MenuPricingService::class)->calculate($menu, -1);
    }
}
