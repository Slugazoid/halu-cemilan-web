<?php

namespace Tests\Feature;

use App\Models\MenuItem;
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

    public function test_promo_route_redirects_to_filtered_catalog_and_announcement_shows_top_discount(): void
    {
        $this->seed();
        $this->seed(HaluCatalogSeeder::class);
        StoreSetting::query()->sole()->forceFill(['is_published' => true])->save();

        $this->get('/promo')->assertRedirect('/menu?promo=1');
        $this->get(route('store.catalog'))->assertOk()
            ->assertSee('s.d. −15%')
            ->assertSee('Khusus web')
            ->assertSee('Mulai Rp21.499')
            ->assertSee('Rp34.799');
    }
}
