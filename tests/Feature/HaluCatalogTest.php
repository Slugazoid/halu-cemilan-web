<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Services\MenuPricingService;
use App\Support\MenuCardPresenter;
use Database\Seeders\HaluCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HaluCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_the_figma_catalog_with_expected_prices(): void
    {
        $this->seed();
        $this->seed(HaluCatalogSeeder::class);
        $this->seed(HaluCatalogSeeder::class); // aman diulang

        $this->assertSame(11, MenuItem::count());
        $this->assertSame(2, PromoCode::count());
        $this->assertSame(['Instagram', 'TikTok', 'Shopee', 'Tokopedia'], array_keys(StoreSetting::current()->socialLinks()));

        $pricing = app(MenuPricingService::class);
        $expected = ['Basreng Campur' => 34799, 'Sosis Goreng' => 17499, 'Paket Hemat 6-in-1' => 32799, 'Siomay Kering Mini' => 4699];

        foreach ($expected as $name => $price) {
            $menu = MenuItem::query()->with(['discounts', 'category.discounts'])->where('name', $name)->firstOrFail();
            $this->assertSame($price, $pricing->cardPricing($menu)['unit_price'], $name);
        }
    }

    public function test_presenter_builds_weight_chips_flavor_count_and_from_price(): void
    {
        $this->seed();
        $this->seed(HaluCatalogSeeder::class);
        $presenter = fn (string $name) => MenuCardPresenter::make(
            MenuItem::query()->with(['category.discounts', 'discounts', 'optionGroups.options'])->where('name', $name)->firstOrFail(),
            app(MenuPricingService::class),
        );

        $siomay = $presenter('Siomay Kering Mini');
        $this->assertSame(['100 g', '500 g'], $siomay['weights']);
        $this->assertSame(3, $siomay['flavor_count']);
        $this->assertTrue($siomay['from']);

        $campur = $presenter('Basreng Campur');
        $this->assertFalse($campur['from']);
        $this->assertSame(40999, $campur['was_price']);
        $this->assertSame(15, $campur['percent']);

        $bundling = $presenter('Bundling Makaroni');
        $this->assertSame('bundling', $bundling['type']);
        $this->assertSame(0, $bundling['flavor_count']);
    }

    public function test_weight_label_and_round_prices_keep_old_rounding(): void
    {
        $this->assertSame('1 kg', MenuCardPresenter::weightLabel(1000));
        $this->assertSame('1,5 kg', MenuCardPresenter::weightLabel(1500));
        $this->assertSame('450 g', MenuCardPresenter::weightLabel(450));
    }

    public function test_announcement_and_catalog_show_top_discount(): void
    {
        $this->seed();
        $this->seed(HaluCatalogSeeder::class);
        StoreSetting::query()->sole()->forceFill(['is_published' => true])->save();

        $this->get(route('store.catalog'))->assertOk()
            ->assertSee('s.d. −15%')
            ->assertSee('Khusus web')
            ->assertSee('Mulai Rp21.499')
            ->assertSee('Rp34.799');
    }

    public function test_seeder_hides_old_menu_with_orders_and_adds_figma_faqs(): void
    {
        $this->seed();
        $old = MenuItem::query()->where('slug', 'basreng-original')->firstOrFail();
        $order = Order::factory()->create();
        $order->items()->create([
            'menu_item_id' => $old->id, 'name' => $old->name, 'base_price' => 10000, 'unit_price' => 10000,
            'options_extra' => 0, 'quantity' => 1, 'line_total' => 10000, 'weight_grams' => 100,
        ]);

        $this->seed(HaluCatalogSeeder::class);

        $this->assertFalse($old->fresh()->is_visible);
        $this->assertSame(5, Faq::query()->visible()->count());
        $this->assertTrue(Faq::query()->visible()->where('question', 'Bagaimana cara membeli cemilan Halu?')->exists());
        $this->assertFalse(Faq::query()->visible()->where('question', 'Bagaimana cara memesan?')->exists());
    }
}
