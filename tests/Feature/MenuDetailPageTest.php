<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Discount;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman detail menu (/menu/{slug}): info lengkap, varian, harga, catatan, menu terkait (WEB6). */
class MenuDetailPageTest extends TestCase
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

    public function test_detail_page_displays_full_product_info_photo_labels_and_breadcrumb(): void
    {
        $category = Category::query()->create(['name' => 'Usus Crispy', 'slug' => 'usus-crispy']);
        $item = $category->menuItems()->create([
            'name' => 'Usus Ayam Crispy',
            'slug' => 'usus-ayam-crispy',
            'description' => 'Usus ayam renyah bumbu gurih.',
            'price' => 18000,
            'weight_grams' => 100,
            'photo_path' => 'menu/usus.webp',
            'photo_alt' => 'Foto usus crispy',
            'labels' => ['Baru', 'Best Seller'],
            'ingredients' => 'Usus ayam, tepung beras, bawang putih, daun jeruk.',
            'shelf_life' => '3 bulan',
        ]);

        $this->get(route('store.item', $item->slug))
            ->assertOk()
            ->assertSee($item->photo_url, false)
            ->assertSee('alt="Foto usus crispy"', false)
            ->assertSee('Usus Ayam Crispy')
            ->assertSee('Usus ayam renyah bumbu gurih.')
            ->assertSee('Rp 18.000')
            ->assertSee('100 g')
            ->assertSee('Usus ayam, tepung beras, bawang putih, daun jeruk.')
            ->assertSee('3 bulan')
            ->assertSeeInOrder(['Best Seller', 'Baru'])
            ->assertSee(route('home'), false)
            ->assertSee(route('store.catalog'), false)
            ->assertSee(route('store.category', $category->slug), false);
    }

    public function test_detail_page_shows_store_placeholder_when_photo_is_missing(): void
    {
        $category = Category::query()->create(['name' => 'Basreng', 'slug' => 'basreng']);
        $item = $category->menuItems()->create([
            'name' => 'Basreng Original',
            'slug' => 'basreng-original',
            'price' => 10000,
            'weight_grams' => 100,
        ]);

        $this->get(route('store.item', $item->slug))
            ->assertOk()
            ->assertSee('bg-brand text-brand-fg', false)
            ->assertSee('>B<', false);
    }

    public function test_detail_page_renders_variant_groups_stepper_note_and_discount_price(): void
    {
        $this->freezeTime();
        $category = Category::query()->create(['name' => 'Makaroni', 'slug' => 'makaroni']);
        $item = $category->menuItems()->create([
            'name' => 'Makaroni Cikruh',
            'slug' => 'makaroni-cikruh',
            'price' => 20000,
            'weight_grams' => 250,
        ]);

        $levelGroup = $item->optionGroups()->create([
            'name' => 'Level pedas',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $levelGroup->options()->createMany([
            ['name' => 'Original', 'extra_price' => 0, 'extra_weight_grams' => 0, 'sort_order' => 1],
            ['name' => 'Pedas Gila', 'extra_price' => 2000, 'extra_weight_grams' => 0, 'sort_order' => 2],
        ]);

        $toppingGroup = $item->optionGroups()->create([
            'name' => 'Topping',
            'is_required' => false,
            'sort_order' => 2,
        ]);
        $toppingGroup->options()->create([
            'name' => 'Ekstra Daun Jeruk',
            'extra_price' => 1500,
            'extra_weight_grams' => 10,
            'sort_order' => 1,
        ]);

        $discount = Discount::query()->create([
            'name' => 'Promo Makaroni',
            'type' => 'percent',
            'value' => 20,
            'starts_at' => now()->subDay(),
            'is_active' => true,
        ]);
        $item->discounts()->attach($discount);

        $this->get(route('store.item', $item->slug))
            ->assertOk()
            ->assertSee('−20%')
            ->assertSee('Rp 16.000')
            ->assertSee('<del class="was" data-detail-was>Rp 20.000</del>', false)
            ->assertSee('data-item-detail-form', false)
            ->assertSee('Pilih level pedas')
            ->assertSee('Wajib dipilih')
            ->assertSee('Original')
            ->assertSee('Pedas Gila')
            ->assertSee('+Rp 2.000')
            ->assertSee('Pilih topping')
            ->assertSee('Opsional')
            ->assertSee('Tanpa pilihan')
            ->assertSee('Ekstra Daun Jeruk')
            ->assertSee('+Rp 1.500')
            ->assertSee('data-qty-minus', false)
            ->assertSee('data-qty-plus', false)
            ->assertSee('data-detail-note', false)
            ->assertSee('Tambah ke keranjang');
    }

    public function test_sold_out_menu_is_accessible_but_cannot_be_added_to_cart(): void
    {
        $category = Category::query()->create(['name' => 'Makaroni', 'slug' => 'makaroni']);
        $item = $category->menuItems()->create([
            'name' => 'Makaroni Balado',
            'slug' => 'makaroni-balado',
            'price' => 9000,
            'weight_grams' => 80,
            'is_available' => false,
        ]);

        $this->get(route('store.item', $item->slug))
            ->assertOk()
            ->assertSee('Habis')
            ->assertSee('Menu ini sedang habis.')
            ->assertDontSee('data-item-detail-form', false);
    }

    public function test_related_menus_prioritize_same_category_and_limit_to_four(): void
    {
        $same = Category::query()->create(['name' => 'Basreng', 'slug' => 'basreng', 'sort_order' => 1]);
        $other = Category::query()->create(['name' => 'Seblak', 'slug' => 'seblak', 'sort_order' => 2]);

        $current = $same->menuItems()->create(['name' => 'Basreng Utama', 'slug' => 'basreng-utama', 'price' => 10000, 'weight_grams' => 100, 'sort_order' => 1]);
        $same->menuItems()->create(['name' => 'Basreng Pedas', 'slug' => 'basreng-pedas', 'price' => 11000, 'weight_grams' => 100, 'sort_order' => 2]);
        $same->menuItems()->create(['name' => 'Basreng Keju', 'slug' => 'basreng-keju', 'price' => 12000, 'weight_grams' => 100, 'sort_order' => 3]);
        $same->menuItems()->create(['name' => 'Basreng Tersembunyi', 'slug' => 'basreng-tersembunyi', 'price' => 12000, 'weight_grams' => 100, 'is_visible' => false]);

        $other->menuItems()->create(['name' => 'Seblak Ori', 'slug' => 'seblak-ori', 'price' => 15000, 'weight_grams' => 150, 'sort_order' => 1]);
        $other->menuItems()->create(['name' => 'Seblak Ceker', 'slug' => 'seblak-ceker', 'price' => 17000, 'weight_grams' => 150, 'sort_order' => 2]);
        $other->menuItems()->create(['name' => 'Seblak Tulang', 'slug' => 'seblak-tulang', 'price' => 18000, 'weight_grams' => 150, 'sort_order' => 3]);

        $this->get(route('store.item', $current->slug))
            ->assertOk()
            ->assertSee('Menu terkait')
            ->assertSeeInOrder(['Basreng Pedas', 'Basreng Keju', 'Seblak Ori', 'Seblak Ceker'])
            ->assertDontSee('Seblak Tulang')
            ->assertDontSee('Basreng Tersembunyi');
    }

    public function test_hidden_or_archived_menu_returns_404(): void
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);
        $hidden = $category->menuItems()->create([
            'name' => 'Menu Rahasia',
            'slug' => 'menu-rahasia',
            'price' => 10000,
            'weight_grams' => 100,
            'is_visible' => false,
        ]);
        $archived = $category->menuItems()->create([
            'name' => 'Menu Lama',
            'slug' => 'menu-lama',
            'price' => 10000,
            'weight_grams' => 100,
        ]);
        $archived->delete();

        $this->get(route('store.item', $hidden->slug))->assertNotFound();
        $this->get(route('store.item', $archived->slug))->assertNotFound();
    }
}
