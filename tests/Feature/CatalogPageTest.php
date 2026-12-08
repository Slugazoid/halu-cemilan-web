<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Halaman menu publik (/menu): kategori, sort_order, kartu menu, cari (WEB5). */
class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        StoreSetting::query()->sole()->forceFill([
            'name' => 'Halu Cemilan Instan',
            'is_published' => true,
        ])->save();
    }

    public function test_menu_page_groups_items_by_category_and_sort_order(): void
    {
        $snacks = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan', 'sort_order' => 2]);
        $drinks = Category::query()->create(['name' => 'Minuman', 'slug' => 'minuman', 'sort_order' => 1]);
        $empty = Category::query()->create(['name' => 'Paket Hemat', 'slug' => 'paket-hemat', 'sort_order' => 3]);

        $snacks->menuItems()->create(['name' => 'Makaroni Pedas', 'slug' => 'makaroni-pedas', 'price' => 10000, 'weight_grams' => 100, 'sort_order' => 2]);
        $snacks->menuItems()->create(['name' => 'Usus Crispy', 'slug' => 'usus-crispy', 'price' => 18000, 'weight_grams' => 100, 'sort_order' => 1]);
        $drinks->menuItems()->create(['name' => 'Es Teh Manis', 'slug' => 'es-teh-manis', 'price' => 5000, 'weight_grams' => 250, 'sort_order' => 1]);
        $empty->menuItems()->create(['name' => 'Paket Tersembunyi', 'slug' => 'paket-tersembunyi', 'price' => 25000, 'weight_grams' => 300, 'is_visible' => false]);

        $response = $this->get(route('store.catalog'));

        $response->assertOk()
            ->assertSee('sticky top-16', false)
            ->assertSee('Beranda')
            ->assertSeeInOrder([
                '>Minuman</h2>',
                'Es Teh Manis',
                '>Camilan</h2>',
                'Usus Crispy',
                'Makaroni Pedas',
            ], false)
            ->assertDontSee('Paket Hemat')
            ->assertDontSee('Paket Tersembunyi');
    }

    public function test_menu_card_shows_photo_or_store_color_placeholder_and_labels(): void
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);

        $withPhoto = $category->menuItems()->create([
            'name' => 'Basreng Daun Jeruk',
            'slug' => 'basreng-daun-jeruk',
            'price' => 12000,
            'weight_grams' => 100,
            'photo_path' => 'menu/basreng.webp',
            'photo_alt' => 'Foto basreng pedas',
            'labels' => ['Baru', 'Best Seller'],
        ]);

        $withoutPhoto = $category->menuItems()->create([
            'name' => 'Seblak Instan',
            'slug' => 'seblak-instan',
            'price' => 15000,
            'weight_grams' => 150,
            'labels' => ['Pedas'],
        ]);

        $response = $this->get(route('store.catalog'));

        $response->assertOk()
            ->assertSee($withPhoto->photo_url, false)
            ->assertSee('alt="Foto basreng pedas"', false)
            ->assertSee('Best Seller')
            ->assertSee('Baru')
            ->assertSee('Pedas')
            ->assertSee('bg-brand text-brand-fg', false)
            ->assertSee('>S<', false)
            ->assertSee('data-menu-id="'.$withoutPhoto->id.'"', false);
    }

    public function test_sold_out_menu_is_grayed_out_and_add_button_is_disabled(): void
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);

        $available = $category->menuItems()->create([
            'name' => 'Basreng Original',
            'slug' => 'basreng-original',
            'price' => 9000,
            'weight_grams' => 100,
            'is_available' => true,
        ]);

        $soldOut = $category->menuItems()->create([
            'name' => 'Makaroni Balado',
            'slug' => 'makaroni-balado',
            'price' => 9000,
            'weight_grams' => 80,
            'is_available' => false,
        ]);

        $response = $this->get(route('store.catalog'));

        $response->assertOk()
            ->assertSee('Habis')
            ->assertSee('bg-zinc-100 text-muted-foreground', false)
            ->assertSee('data-menu-id="'.$available->id.'"', false)
            ->assertDontSee('data-menu-id="'.$soldOut->id.'"', false)
            ->assertSee('aria-label="Makaroni Balado sedang habis"', false)
            ->assertSee('disabled', false);
    }

    public function test_search_filters_menus_and_renders_empty_state(): void
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);
        $category->menuItems()->create(['name' => 'Usus Ayam Crispy', 'slug' => 'usus-ayam-crispy', 'price' => 18000, 'weight_grams' => 100]);
        $category->menuItems()->create(['name' => 'Basreng Pedas', 'slug' => 'basreng-pedas', 'price' => 10000, 'weight_grams' => 100]);

        $this->get(route('store.catalog'))
            ->assertOk()
            ->assertSee('data-catalog-root', false)
            ->assertSee('data-catalog-search-input', false)
            ->assertSee('data-menu-name="usus ayam crispy"', false)
            ->assertDontSee('Menu tidak ditemukan.');

        $this->get(route('store.catalog', ['cari' => 'Usus']))
            ->assertOk()
            ->assertSee('Usus Ayam Crispy')
            ->assertDontSee('Basreng Pedas');

        $this->get(route('store.catalog', ['cari' => 'TidakAdaMenu']))
            ->assertOk()
            ->assertSee('Menu tidak ditemukan.')
            ->assertSee('Hapus pencarian');
    }

    public function test_menu_card_discount_slot_renders_strikethrough_price_and_badge(): void
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);
        $item = $category->menuItems()->create([
            'name' => 'Usus Ayam Crispy',
            'slug' => 'usus-ayam-crispy',
            'price' => 18000,
            'weight_grams' => 100,
        ]);

        $html = Blade::render('<x-store.menu-card :item="$item" :discounted-price="14400" discount-badge="-20%" />', ['item' => $item]);

        $this->assertStringContainsString('<del', $html);
        $this->assertStringContainsString('Rp 18.000', $html);
        $this->assertStringContainsString('Rp 14.400', $html);
        $this->assertStringContainsString('-20%', $html);
    }

    public function test_catalog_and_home_display_active_menu_and_category_discounts(): void
    {
        $this->freezeTime();
        $snacks = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan', 'sort_order' => 1]);
        $drinks = Category::query()->create(['name' => 'Minuman', 'slug' => 'minuman', 'sort_order' => 2]);

        $percentMenu = $snacks->menuItems()->create([
            'name' => 'Usus Ayam Crispy',
            'slug' => 'usus-ayam-crispy',
            'price' => 18000,
            'weight_grams' => 100,
            'is_featured' => true,
        ]);
        $fixedMenu = $drinks->menuItems()->create([
            'name' => 'Es Teh Jumbo',
            'slug' => 'es-teh-jumbo',
            'price' => 15000,
            'weight_grams' => 250,
        ]);

        $smallDiscount = Discount::query()->create([
            'name' => 'Promo Kecil',
            'type' => 'percent',
            'value' => 10,
            'starts_at' => now()->subDay(),
            'is_active' => true,
        ]);
        $bigPercentDiscount = Discount::query()->create([
            'name' => 'Promo Besar',
            'type' => 'percent',
            'value' => 20,
            'starts_at' => now()->subDay(),
            'is_active' => true,
        ]);
        $categoryFixedDiscount = Discount::query()->create([
            'name' => 'Diskon Minuman',
            'type' => 'fixed',
            'value' => 5000,
            'starts_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $percentMenu->discounts()->attach([$smallDiscount->id, $bigPercentDiscount->id]);
        $drinks->discounts()->attach($categoryFixedDiscount->id);

        $this->get(route('store.catalog'))
            ->assertOk()
            ->assertSee('-20%')
            ->assertDontSee('-10%')
            ->assertSee('Rp 14.400')
            ->assertSee('<del class="text-xs text-muted-foreground">Rp 18.000</del>', false)
            ->assertSee('data-menu-price="14400"', false)
            ->assertSee('Hemat Rp 5.000')
            ->assertSee('Rp 10.000')
            ->assertSee('<del class="text-xs text-muted-foreground">Rp 15.000</del>', false)
            ->assertSee('data-menu-price="10000"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('-20%')
            ->assertSee('Rp 14.400')
            ->assertSee('<del class="text-xs text-muted-foreground">Rp 18.000</del>', false);
    }

    public function test_inactive_scheduled_and_expired_discounts_do_not_appear_in_catalog(): void
    {
        $this->freezeTime();
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);
        $menu = $category->menuItems()->create([
            'name' => 'Basreng Pedas',
            'slug' => 'basreng-pedas',
            'price' => 12000,
            'weight_grams' => 100,
        ]);

        $inactive = Discount::query()->create([
            'name' => 'Nonaktif',
            'type' => 'percent',
            'value' => 25,
            'starts_at' => now()->subDay(),
            'is_active' => false,
        ]);
        $scheduled = Discount::query()->create([
            'name' => 'Besok',
            'type' => 'percent',
            'value' => 30,
            'starts_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $expired = Discount::query()->create([
            'name' => 'Berakhir',
            'type' => 'fixed',
            'value' => 4000,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subMinute(),
            'is_active' => true,
        ]);

        $menu->discounts()->attach([$inactive->id, $scheduled->id, $expired->id]);

        $this->get(route('store.catalog'))
            ->assertOk()
            ->assertSee('Rp 12.000')
            ->assertSee('data-menu-price="12000"', false)
            ->assertDontSee('<del', false)
            ->assertDontSee('-25%')
            ->assertDontSee('-30%')
            ->assertDontSee('Hemat Rp 4.000');
    }
}
