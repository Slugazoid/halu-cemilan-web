<?php

namespace Tests\Feature;

use App\Livewire\Admin\Discounts;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Models\Order;
use App\Support\PublicCache;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDiscountsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function menu(): MenuItem
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);

        return $category->menuItems()->create(['name' => 'Basreng', 'slug' => 'basreng', 'price' => 15000, 'weight_grams' => 100]);
    }

    private function form(MenuItem $menu): Testable
    {
        return Livewire::test(Discounts::class, ['showForm' => true])
            ->set('form.name', 'Promo akhir pekan')->set('form.type', 'percent')->set('form.value', 20)
            ->set('form.starts_at', '2026-12-01T10:00')->set('targetIds', [(string) $menu->id]);
    }

    public function test_owner_creates_and_edits_discount_targets_and_public_cache_is_cleared(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu = $this->menu();
        $version = PublicCache::version();
        $this->get(route('admin.promo'))->assertOk()->assertSeeLivewire(Discounts::class);
        $this->get(route('admin.discounts.create'))->assertOk()->assertSee('Tambah diskon');

        $this->form($menu)->call('save')->assertHasNoErrors()->assertRedirect(route('admin.promo'));

        $discount = Discount::query()->sole();
        $this->assertSame(20, $discount->value);
        $this->assertSame([$menu->id], $discount->menuItems->modelKeys());
        $this->assertNull($discount->ends_at);
        $this->assertGreaterThan($version, PublicCache::version());
        $this->get(route('admin.discounts.edit', $discount))->assertOk()->assertSee('Ubah diskon');

        Livewire::test(Discounts::class, ['showForm' => true, 'discountId' => $discount->id])
            ->set('form.name', 'Promo kategori')->set('form.type', 'fixed')->set('form.value', 1000)
            ->set('targetType', 'category')->set('targetIds', [(string) $menu->category_id])
            ->set('form.ends_at', '2026-12-03T10:00')->call('save')->assertHasNoErrors();

        $this->assertSame('Promo kategori', $discount->refresh()->name);
        $this->assertSame(0, $discount->menuItems()->count());
        $this->assertSame([$menu->category_id], $discount->categories()->pluck('categories.id')->all());
        $this->assertSame('2026-12-03 10:00:00', $discount->ends_at->format('Y-m-d H:i:s'));
    }

    public function test_guests_and_staff_cannot_access_discount_pages_or_actions(): void
    {
        $this->get(route('admin.promo'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.discounts.create'))->assertRedirectToRoute('admin.login');
        Livewire::test(Discounts::class)->assertForbidden();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Diskon &amp; kode promo', false);
        $this->get(route('admin.promo'))->assertForbidden();
        $this->get(route('admin.discounts.create'))->assertForbidden();
        Livewire::test(Discounts::class)->assertForbidden();
        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_owner_sees_discounts_under_operations_and_typing_search_resets_pagination(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Operasional', 'Diskon &amp; kode promo', 'Toko'], false);

        for ($index = 0; $index < 11; $index++) {
            Discount::query()->create([
                'name' => $index === 0 ? 'Diskon khusus' : 'Promo biasa '.$index,
                'type' => 'percent', 'value' => 10, 'starts_at' => now()->subDay(), 'is_active' => true,
            ]);
        }

        Livewire::test(Discounts::class)->set('pageSize', '10')->call('applyPageSize')->call('nextPage')
            ->assertViewHas('discounts', fn ($discounts): bool => $discounts->currentPage() === 2)
            ->set('search', 'khusus')->assertHasNoErrors()->assertSee('Diskon khusus')->assertDontSee('Promo biasa')
            ->assertViewHas('discounts', fn ($discounts): bool => $discounts->currentPage() === 1 && $discounts->total() === 1)
            ->call('applyFilters')->assertHasNoErrors()->assertSee('Diskon khusus')
            ->set('search', '')->assertViewHas('discounts', fn ($discounts): bool => $discounts->currentPage() === 1 && $discounts->total() === 11);
    }

    public function test_searching_target_menus_preserves_selections_when_saving(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $basreng = $this->menu();
        $keripik = $basreng->category->menuItems()->create(['name' => 'Keripik pedas', 'slug' => 'keripik', 'price' => 10000, 'weight_grams' => 100]);

        $this->form($basreng)
            ->set('menuSearch', 'Keripik')->assertViewHas('menus', fn ($menus): bool => $menus->modelKeys() === [$keripik->id])
            ->assertSet('targetIds', [(string) $basreng->id])
            ->set('targetIds', [(string) $basreng->id, (string) $keripik->id])
            ->set('menuSearch', 'tidak ada')->assertSee('Tidak ada menu yang cocok.')
            ->set('menuSearch', '')->assertSee('Basreng')->assertSee('Keripik pedas')->assertSee('2 menu dipilih.')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.promo'));

        $this->assertEqualsCanonicalizing([$basreng->id, $keripik->id], Discount::query()->sole()->menuItems()->pluck('menu_items.id')->all());
    }

    public function test_bulk_deletion_requires_confirmation_and_only_deletes_confirmed_selection(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $discounts = collect(range(1, 11))->map(fn ($index) => Discount::query()->create([
            'name' => 'Promo '.$index, 'type' => 'percent', 'value' => 10,
            'starts_at' => now()->subDay(), 'is_active' => true,
        ]));

        $list = Livewire::test(Discounts::class)->set('pageSize', '10')->call('applyPageSize')->call('selectPage')
            ->assertCount('selectedDiscountIds', 10)->call('confirmDeleteSelected')
            ->assertHasNoErrors()->assertSee('Hapus 10 diskon terpilih?');
        $this->assertDatabaseCount('discounts', 11);
        $list->call('cancelDelete')->assertSet('deletingIds', []);

        $list->call('selectPage')->call('nextPage')->assertSet('selectedDiscountIds', [])
            ->call('selectPage')->assertSet('selectedDiscountIds', [(string) $discounts->first()->id])
            ->set('search', 'Promo 11')->assertSet('selectedDiscountIds', [])
            ->call('selectPage')->assertSet('selectedDiscountIds', [(string) $discounts->last()->id])
            ->call('selectPage')->assertSet('selectedDiscountIds', []);

        $list->set('selectedDiscountIds', [(string) $discounts->first()->id, '999999'])->call('confirmDeleteSelected')
            ->assertHasErrors('selectedDiscountIds.1');
        $this->assertDatabaseCount('discounts', 11);

        $list->set('selectedDiscountIds', [(string) $discounts->last()->id])->call('confirmDeleteSelected')
            ->assertHasNoErrors()->set('selectedDiscountIds', [(string) $discounts->first()->id])
            ->call('delete')->assertSet('selectedDiscountIds', [])->assertSet('deletingIds', []);
        $this->assertModelMissing($discounts->last());
        $this->assertModelExists($discounts->first());
        $this->assertDatabaseCount('discounts', 10);
    }

    public function test_switch_applies_same_state_to_selected_discounts_only(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $create = fn ($name, $active) => Discount::query()->create([
            'name' => $name, 'type' => 'percent', 'value' => 10,
            'starts_at' => now()->subDay(), 'is_active' => $active,
        ]);
        $first = $create('Pertama', true);
        $second = $create('Kedua', false);
        $other = $create('Lainnya', true);
        $list = Livewire::test(Discounts::class)->set('selectedDiscountIds', [(string) $first->id, (string) $second->id]);

        $list->call('toggleActive', $first->id)->assertHasNoErrors();
        $this->assertFalse($first->refresh()->is_active);
        $this->assertFalse($second->refresh()->is_active);
        $this->assertTrue($other->refresh()->is_active);

        $list->call('toggleActive', $second->id)->assertHasNoErrors();
        $this->assertTrue($first->refresh()->is_active);
        $this->assertTrue($second->refresh()->is_active);

        $list->call('toggleActive', $other->id)->assertHasNoErrors();
        $this->assertFalse($other->refresh()->is_active);
        $this->assertTrue($first->refresh()->is_active);
        $this->assertTrue($second->refresh()->is_active);

        $list->set('selectedDiscountIds', [(string) $first->id, '999999'])->call('toggleActive', $first->id)
            ->assertHasErrors('selectedDiscountIds.1');
        $this->assertTrue($first->refresh()->is_active);
    }

    public function test_price_preview_follows_targets_and_discount_amount_with_rounding(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu = $this->menu();
        $cheap = $menu->category->menuItems()->create(['name' => 'Kerupuk', 'slug' => 'kerupuk', 'price' => 1000, 'weight_grams' => 50]);

        $form = $this->form($menu)->assertViewHas('pricePreview', fn ($rows): bool => $rows->count() === 1
            && $rows->first()['price'] === 12000 && $rows->first()['savings'] === 3000);
        $form->set('form.type', 'fixed')->set('form.value', 10)
            ->assertViewHas('pricePreview', fn ($rows): bool => $rows->first()['price'] === 14900 && $rows->first()['savings'] === 100)
            ->set('targetType', 'category')->set('targetIds', [(string) $menu->category_id])
            ->set('form.value', 1000)->assertViewHas('pricePreview', fn ($rows): bool => $rows->count() === 2
                && $rows->firstWhere('id', $cheap->id)['price'] === null
                && $rows->firstWhere('id', $menu->id)['price'] === 14000)
            ->set('form.value', '')->assertViewHas('pricePreview', fn ($rows): bool => $rows->every(fn ($row): bool => $row['price'] === null));

        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_owner_reads_discount_details_and_category_prices_without_editing(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu = $this->menu();
        $discount = Discount::query()->create(['name' => 'Promo detail', 'type' => 'percent', 'value' => 20,
            'starts_at' => now()->subDay(), 'is_active' => false]);
        $discount->categories()->attach($menu->category_id);
        $extra = $menu->category->menuItems()->create(['name' => 'Keripik', 'slug' => 'keripik', 'price' => 10900, 'weight_grams' => 100]);

        $list = Livewire::test(Discounts::class)->set('search', 'Promo detail')->call('showDetail', $discount->id)
            ->assertSee('Rincian harga menu')->assertSee('20%')->assertSee('Nonaktif')->assertSee('Tanpa batas akhir')
            ->assertViewHas('detailPrices', fn ($rows): bool => $rows->count() === 2
                && $rows->firstWhere('id', $menu->id)['price'] === 12000
                && $rows->firstWhere('id', $extra->id)['price'] === 8700)
            ->assertSet('editingId', null)->assertSet('showForm', false);

        $this->assertSame(20, $discount->refresh()->value);
        $this->assertFalse($discount->is_active);
        $list->call('closeDetail')->assertSet('detailId', null)->assertSet('search', 'Promo detail');

        $discount->categories()->detach();
        $discount->menuItems()->attach($menu->id);
        $list->call('showDetail', $discount->id)->assertViewHas('detailPrices', fn ($rows): bool => $rows->count() === 1
            && $rows->first()['id'] === $menu->id);
        Livewire::test(Discounts::class)->call('showDetail', 999999)->assertNotFound();
    }

    public function test_discount_detail_marks_winner_overlaps_equal_discounts_and_inactive_periods(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu = $this->menu();
        $categoryDiscount = Discount::query()->create(['name' => 'Kategori 10%', 'type' => 'percent', 'value' => 10,
            'starts_at' => now()->subDay(), 'is_active' => true]);
        $categoryDiscount->categories()->attach($menu->category_id);
        $menuDiscount = Discount::query()->create(['name' => 'Menu 50%', 'type' => 'percent', 'value' => 50,
            'starts_at' => now()->subDay(), 'is_active' => true]);
        $menuDiscount->menuItems()->attach($menu->id);

        $list = Livewire::test(Discounts::class)->call('showDetail', $categoryDiscount->id)
            ->assertSee('Diskon lain lebih besar')
            ->assertViewHas('detailPrices', fn ($rows): bool => $rows->first()['price'] === 13500
                && $rows->first()['actual_price'] === 7500 && $rows->first()['applied_discount_name'] === 'Menu 50%')
            ->assertDontSee('Lihat diskon terkait');
        $list->call('showDetail', $menuDiscount->id)->assertSee('Diskon ini dipakai');

        $menuDiscount->update(['value' => 10]);
        $list->call('showDetail', $menuDiscount->id)->assertSee('Diskon lain setara dipakai')
            ->assertViewHas('detailPrices', fn ($rows): bool => $rows->first()['actual_price'] === 13500
                && $rows->first()['applied_discount_name'] === 'Kategori 10%');

        foreach ([['is_active' => false], ['is_active' => true, 'starts_at' => now()->addDay()],
            ['starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]] as $attributes) {
            $menuDiscount->update($attributes);
            $list->call('showDetail', $menuDiscount->id)->assertSee('Diskon ini tidak berlaku')
                ->assertViewHas('detailPrices', fn ($rows): bool => $rows->first()['actual_price'] === 13500);
        }

        $categoryDiscount->update(['is_active' => false]);
        $list->call('showDetail', $menuDiscount->id)->assertSee('Tanpa diskon')
            ->assertViewHas('detailPrices', fn ($rows): bool => $rows->first()['actual_price'] === 15000
                && $rows->first()['applied_discount_name'] === null);
    }

    public function test_overview_shows_all_currently_active_discounts_independent_of_list_filters(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu = $this->menu();
        foreach (range(1, 11) as $index) {
            $discount = Discount::query()->create(['name' => 'Actif '.$index, 'type' => 'percent', 'value' => $index,
                'starts_at' => now()->subDay(), 'is_active' => true]);
            $discount->menuItems()->attach($menu->id);
        }
        foreach ([['name' => 'Off', 'is_active' => false], ['name' => 'Future', 'starts_at' => now()->addDay()],
            ['name' => 'Expired', 'ends_at' => now()]] as $attributes) {
            Discount::query()->create(array_merge(['type' => 'percent', 'value' => 10, 'starts_at' => now()->subDay(), 'is_active' => true], $attributes));
        }

        $list = Livewire::test(Discounts::class)->set('search', 'Off')->set('statusFilter', 'inactive')->call('applyFilters')
            ->call('showActiveDetails')->assertSet('showAllActive', true)->assertSee('Seluruh diskon aktif')
            ->assertViewHas('activeDetails', fn ($entries): bool => $entries->count() === 11
                && $entries->pluck('discount.name')->contains('Actif 11')
                && ! $entries->pluck('discount.name')->contains('Future')
                && $entries->first()['prices']->first()['applied_discount_name'] === 'Actif 11')
            ->assertDontSee('Lihat diskon terkait');
        $list->call('closeActiveDetails')->assertSet('showAllActive', false)->assertSet('search', 'Off')->assertSet('statusFilter', 'inactive');
        Discount::query()->update(['is_active' => false]);
        $list->call('showActiveDetails')->assertSee('Belum ada diskon yang sedang aktif.');
    }

    public function test_page_size_choices_reset_page_and_selection_and_support_bulk_actions(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        foreach (range(1, 35) as $index) {
            Discount::query()->create(['name' => 'Promo '.$index, 'type' => 'percent', 'value' => 10,
                'starts_at' => now()->subDay(), 'is_active' => true]);
        }

        $list = Livewire::test(Discounts::class)
            ->assertViewHas('discounts', fn ($rows): bool => $rows->count() === 20 && $rows->lastPage() === 2)
            ->call('nextPage')->call('selectPage')->assertCount('selectedDiscountIds', 15)
            ->set('pageSize', '10')->call('applyPageSize')->assertHasNoErrors()->assertSet('selectedDiscountIds', [])
            ->assertViewHas('discounts', fn ($rows): bool => $rows->count() === 10 && $rows->currentPage() === 1 && $rows->lastPage() === 4);

        foreach (['20', '50', '100'] as $size) {
            $list->set('pageSize', $size)->call('applyPageSize')->assertHasNoErrors()->assertSet('perPage', (int) $size)
                ->assertViewHas('discounts', fn ($rows): bool => $rows->count() === min(35, (int) $size));
        }

        $list->call('selectPage')->assertCount('selectedDiscountIds', 35)
            ->call('toggleActive', Discount::query()->first()->id)->assertHasNoErrors();
        $this->assertSame(35, Discount::query()->where('is_active', false)->count());
        $list->call('confirmDeleteSelected')->assertHasNoErrors()->assertCount('deletingIds', 35)->call('cancelDelete');
        $list->set('pageSize', '500')->call('applyPageSize')->assertHasErrors('pageSize')->assertSet('perPage', 100);
        $this->assertDatabaseCount('discounts', 35);
    }

    public function test_manual_page_jump_checks_bounds_and_clears_selection(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        foreach (range(1, 35) as $index) {
            Discount::query()->create(['name' => 'Promo '.$index, 'type' => 'percent', 'value' => 10,
                'starts_at' => now()->subDay(), 'is_active' => true]);
        }

        $list = Livewire::test(Discounts::class)->set('pageSize', '10')->call('applyPageSize')->call('selectPage')
            ->set('jumpPage', '4')->call('jumpToPage')->assertHasNoErrors()->assertDispatched('discount-page-jumped')
            ->assertSet('selectedDiscountIds', [])->assertSet('jumpPage', '')
            ->assertViewHas('discounts', fn ($rows): bool => $rows->currentPage() === 4 && $rows->count() === 5);
        foreach (['0', '5', '1.5', 'abc'] as $invalid) {
            $list->set('jumpPage', $invalid)->call('jumpToPage')->assertHasErrors('jumpPage')
                ->assertViewHas('discounts', fn ($rows): bool => $rows->currentPage() === 4);
        }
        $list->set('search', 'Promo 35')->set('jumpPage', '2')->call('jumpToPage')->assertHasErrors('jumpPage');
    }

    public static function invalidOwners(): array
    {
        return ['inactive' => [false, false], 'temporary password' => [true, true]];
    }

    #[DataProvider('invalidOwners')]
    public function test_inactive_owners_and_owners_with_temporary_passwords_cannot_use_discount_actions(bool $active, bool $temporary): void
    {
        $this->actingAs(Admin::factory()->owner()->create(['is_active' => $active, 'must_change_password' => $temporary]), 'admin');

        Livewire::test(Discounts::class)->assertForbidden();
    }

    public static function invalidForms(): array
    {
        return [
            'percent zero' => ['form.value', 0],
            'percent above ninety' => ['form.value', 91],
            'fraction' => ['form.value', 10.5],
            'empty name' => ['form.name', '   '],
            'long name' => ['form.name', str_repeat('a', 81)],
            'unknown type' => ['form.type', 'random'],
            'end before start' => ['form.ends_at', '2026-12-01T09:59'],
            'end equals start' => ['form.ends_at', '2026-12-01T10:00'],
            'invalid date' => ['form.starts_at', 'invalid'],
            'empty targets' => ['targetIds', []],
        ];
    }

    #[DataProvider('invalidForms')]
    public function test_invalid_discount_input_is_rejected_without_writing_records(string $field, mixed $value): void
    {
        $menu = $this->menu();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');

        $this->form($menu)->set($field, $value)->call('save')->assertHasErrors($field);

        $this->assertDatabaseCount('discounts', 0);
        $this->assertDatabaseCount('discountables', 0);
    }

    public function test_nominal_discount_is_rejected_when_any_target_menu_is_too_cheap(): void
    {
        $menu = $this->menu();
        $menu->category->menuItems()->create(['name' => 'Kerupuk murah', 'slug' => 'kerupuk', 'price' => 1000, 'weight_grams' => 50]);
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');

        $form = $this->form($menu)->set('form.type', 'fixed')->set('form.value', 1000)
            ->set('targetType', 'category')->set('targetIds', [(string) $menu->category_id])->call('save')
            ->assertHasErrors('nominalDiscount')->assertSee('Potongan belum bisa disimpan')->assertSee('Kerupuk murah');

        $this->assertDatabaseCount('discounts', 0);

        $form->call('dismissNominalWarning')->assertHasNoErrors('nominalDiscount')->assertSet('form.value', 1000)
            ->set('form.value', 500)->call('save')->assertHasNoErrors()->assertRedirect(route('admin.promo'));

        $this->assertDatabaseHas('discounts', ['value' => 500, 'type' => 'fixed']);
    }

    public function test_archived_or_missing_targets_and_multiple_categories_are_rejected(): void
    {
        $menu = $this->menu();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $menu->delete();
        $this->form($menu)->call('save')->assertHasErrors('targetIds.0');
        $this->form($menu)->set('targetIds', [999999])->call('save')->assertHasErrors('targetIds.0');
        $this->form($menu)->set('targetType', 'category')->set('targetIds', [$menu->category_id, $menu->category_id])
            ->call('save')->assertHasErrors('targetIds');
        $this->assertDatabaseCount('discounts', 0);
    }

    public function test_list_shows_statuses_searches_and_filters_without_rendering_raw_html(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        foreach ([
            ['name' => '<script>alert(1)</script>', 'starts_at' => now()->subHour()],
            ['name' => 'Besok', 'starts_at' => now()->addDay()],
            ['name' => 'Kemarin', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()],
            ['name' => 'Dimatikan', 'starts_at' => now()->subDay(), 'is_active' => false],
        ] as $attributes) {
            Discount::query()->create(array_replace(['type' => 'percent', 'value' => 10, 'is_active' => true], $attributes));
        }

        Livewire::test(Discounts::class)->assertSee('Aktif')->assertSee('Terjadwal')->assertSee('Berakhir')->assertSee('Nonaktif')
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->set('statusFilter', 'scheduled')->call('applyFilters')->assertSee('Besok')->assertDontSee('Kemarin')
            ->set('statusFilter', '')->set('search', 'Kemarin')->call('applyFilters')->assertSee('Kemarin')->assertDontSee('Besok');
    }

    public function test_toggle_and_delete_preserve_historical_order_item_snapshots(): void
    {
        $menu = $this->menu();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->form($menu)->call('save')->assertHasNoErrors();
        $discount = Discount::query()->sole();
        $order = Order::query()->create([
            'code' => 'HC-0001', 'customer_name' => 'Pembeli', 'customer_phone' => '6281234567890',
            'address_snapshot' => ['street_address' => 'Jl. Melati No. 10'],
            'subtotal' => 12000, 'total_estimate' => 12000, 'total_weight_grams' => 100, 'idempotency_key' => (string) Str::uuid(),
        ]);
        $item = $order->items()->create([
            'name' => 'Basreng', 'base_price' => 15000, 'unit_price' => 12000, 'discount_id' => $discount->id,
            'quantity' => 1, 'line_total' => 12000, 'weight_grams' => 100,
        ]);

        $list = Livewire::test(Discounts::class)->call('toggleActive', $discount->id)->assertHasNoErrors();
        $this->assertFalse($discount->refresh()->is_active);
        $list->call('confirmDelete', $discount->id)->call('cancelDelete')->assertSet('deletingId', null);
        $this->assertModelExists($discount);
        $list->call('confirmDelete', $discount->id)->call('delete')->assertHasNoErrors();

        $this->assertDatabaseCount('discounts', 0);
        $this->assertDatabaseCount('discountables', 0);
        $this->assertNull($item->refresh()->discount_id);
        $this->assertSame(12000, $item->unit_price);
        $this->assertSame(12000, $order->refresh()->total_estimate);
    }

    public function test_unknown_discount_edit_returns_not_found(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        $this->get(route('admin.discounts.edit', 999999))->assertNotFound();
    }
}
