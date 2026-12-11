<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Orders;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\StoreSetting;
use Database\Seeders\OrderDemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminOrderListTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_manual_page_jump_respects_filters_bounds_and_clears_selection(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        Order::factory()->count(35)->create(['status' => OrderStatus::Ordered]);

        $list = Livewire::test(Orders::class)->set('pageSize', '10')->call('applyPageSize')->call('selectPage')
            ->set('jumpPage', '4')->call('jumpToPage')->assertHasNoErrors()->assertDispatched('order-page-jumped')
            ->assertSet('selected', [])->assertSet('jumpPage', '')
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 4 && $orders->count() === 5);

        foreach (['0', '5', '1.5', 'abc'] as $invalid) {
            $list->set('jumpPage', $invalid)->call('jumpToPage')->assertHasErrors('jumpPage')
                ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 4);
        }
        $list->set('statusFilter', 'batal')->call('applyFilters')->set('jumpPage', '2')->call('jumpToPage')->assertHasErrors('jumpPage');
    }

    public static function roles(): array
    {
        return ['owner' => [true], 'staff' => [false]];
    }

    #[DataProvider('roles')]
    public function test_owner_and_staff_view_the_order_list_and_change_status(bool $owner): void
    {
        $this->freezeTime();
        $admin = $owner ? Admin::factory()->owner()->create() : Admin::factory()->create();
        $order = Order::factory()->create(['code' => 'HC-0123']);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.pesanan'))->assertOk()->assertSeeLivewire(Orders::class);

        Livewire::test(Orders::class)->set('selected', [(string) $order->id])
            ->set('newStatus', 'diproses')->call('updateSelectedStatus')->assertHasNoErrors();

        $this->assertSame(OrderStatus::Processing, $order->refresh()->status);
        $this->assertSame(now()->getTimestamp(), $order->status_changed_at->getTimestamp());
        $log = ActivityLog::query()->sole();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame('dipesan', $log->properties['from']);
        $this->assertSame('diproses', $log->properties['to']);
    }

    public function test_anonymous_and_customer_accounts_cannot_read_or_change_orders(): void
    {
        $order = Order::factory()->create();
        $this->get(route('admin.pesanan'))->assertRedirectToRoute('admin.login');
        $this->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('admin.pesanan'))
            ->assertRedirectToRoute('admin.login');

        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
        Livewire::test(Orders::class)->assertForbidden();
    }

    public function test_deactivated_staff_cannot_use_the_order_list(): void
    {
        $admin = Admin::factory()->create(['is_active' => false]);
        $order = Order::factory()->create();
        $this->actingAs($admin, 'admin');
        Livewire::test(Orders::class)->assertForbidden();
        $this->get(route('admin.pesanan'))
            ->assertRedirectToRoute('admin.login');
        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
    }

    public function test_bulk_update_only_changes_selected_orders_and_records_each_change_once(): void
    {
        $admin = Admin::factory()->create();
        $orders = Order::factory()->count(3)->create();
        $ids = [$orders[0]->id, $orders[1]->id];
        $this->actingAs($admin, 'admin');

        Livewire::test(Orders::class)->set('selected', array_map(strval(...), $ids))
            ->set('newStatus', 'dikirim')->call('updateSelectedStatus')->assertHasNoErrors()->assertSet('selected', []);

        $this->assertSame(OrderStatus::Shipped, $orders[0]->refresh()->status);
        $this->assertSame(OrderStatus::Shipped, $orders[1]->refresh()->status);
        $this->assertSame(OrderStatus::Ordered, $orders[2]->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 2);

        Livewire::test(Orders::class)->set('selected', $ids)->set('newStatus', 'dikirim')
            ->call('updateSelectedStatus')->assertHasNoErrors();
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_invalid_or_missing_bulk_orders_leave_every_order_unchanged(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Orders::class)->set('selected', [$order->id])->set('newStatus', 'invalid')
            ->call('updateSelectedStatus')->assertHasErrors('newStatus');

        Livewire::test(Orders::class)->set('newStatus', 'selesai')
            ->call('updateSelectedStatus')->assertHasErrors('selected');

        Livewire::test(Orders::class)->set('selected', [$order->id, $order->id + 999])
            ->set('newStatus', 'selesai')->call('updateSelectedStatus')->assertHasErrors('selected');

        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_filter_searches_code_name_and_phone_and_applies_status_and_dates(): void
    {
        $this->freezeTime();
        $match = Order::factory()->create([
            'code' => 'HC-0101', 'customer_name' => 'Pembeli Bandung', 'customer_phone' => '6281234567890',
            'status' => OrderStatus::Processing, 'created_at' => now()->startOfDay()->addHours(8),
        ]);
        $other = Order::factory()->create(['created_at' => now()->subDays(3)]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        foreach (['HC-0101', 'Bandung', '34567890'] as $term) {
            Livewire::test(Orders::class)->set('search', $term)->call('applyFilters')
                ->assertHasNoErrors()->assertSee($match->code)->assertDontSee($other->code);
        }

        Livewire::test(Orders::class)->set('statusFilter', 'diproses')
            ->set('fromDate', now()->toDateString())->set('toDate', now()->toDateString())
            ->call('applyFilters')->assertHasNoErrors()->assertSee($match->code)->assertDontSee($other->code)
            ->call('clearFilters')->assertSee($other->code);
    }

    #[TestWith(['081234567890'])]
    #[TestWith(['0812-3456-7890'])]
    #[TestWith(['+62 812 3456 7890'])]
    #[TestWith(['6281234567890'])]
    #[TestWith(['0812'])]
    #[TestWith(['890'])]
    public function test_phone_search_accepts_displayed_and_international_formats(string $search): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $match = Order::factory()->create(['code' => 'HC-0101', 'customer_phone' => '6281234567890']);
        $other = Order::factory()->create(['code' => 'HC-0202', 'customer_phone' => '6281399999999']);

        Livewire::test(Orders::class)->set('search', $search)->assertHasNoErrors()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->id === $match->id)
            ->assertSee('0812-3456-7890')->assertDontSee($other->code)
            ->call('applyFilters')->assertHasNoErrors()->assertSee($match->code)->assertDontSee($other->code);

        $this->assertSame('6281234567890', $match->refresh()->customer_phone);
    }

    public function test_normalized_phone_search_still_respects_status_and_date_filters(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $match = Order::factory()->create(['customer_phone' => '6281234567890', 'status' => OrderStatus::Processing]);
        Order::factory()->create(['customer_phone' => '6281234567890', 'status' => OrderStatus::Cancelled]);
        Order::factory()->create(['customer_phone' => '6281234567890', 'status' => OrderStatus::Processing, 'created_at' => now()->subDays(2)]);

        Livewire::test(Orders::class)->set('statusFilter', 'diproses')->set('fromDate', now()->toDateString())
            ->set('search', '0812-3456-7890')->assertHasNoErrors()
            ->assertViewHas('orders', fn ($orders) => $orders->total() === 1 && $orders->first()->id === $match->id);
    }

    public function test_invalid_date_range_does_not_apply_filters(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(Orders::class)->set('fromDate', '2026-12-06')->set('toDate', '2026-12-01')
            ->call('applyFilters')->assertHasErrors('toDate')
            ->assertSet('filters.from', '');
    }

    public function test_date_filter_includes_the_entire_last_day_and_excludes_surrounding_days(): void
    {
        $first = Order::factory()->create(['created_at' => '2026-11-28 00:00:00']);
        $last = Order::factory()->create(['created_at' => '2026-11-28 23:59:59']);
        $before = Order::factory()->create(['created_at' => '2026-11-27 23:59:59']);
        $after = Order::factory()->create(['created_at' => '2026-11-29 00:00:00']);
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Orders::class)->set('fromDate', '2026-11-28')->set('toDate', '2026-11-28')
            ->call('applyFilters')->assertHasNoErrors()->assertSee($first->code)->assertSee($last->code)
            ->assertDontSee($before->code)->assertDontSee($after->code);
    }

    public function test_status_migration_initializes_existing_orders_and_future_orders_default_to_ordered(): void
    {
        $migration = require database_path('migrations/2026_11_29_122535_add_status_to_orders_table.php');
        $migration->down();
        $legacy = Order::factory()->make();
        unset($legacy->status);
        $legacy->save();
        $migration->up();

        $this->assertSame(OrderStatus::Ordered, $legacy->refresh()->status);
        $this->assertNull($legacy->status_changed_at);

        $new = Order::factory()->make();
        unset($new->status);
        $new->save();
        $this->assertSame(OrderStatus::Ordered, $new->refresh()->status);
    }

    public function test_order_list_sums_item_quantities(): void
    {
        $order = Order::factory()->create([
            'customer_name' => 'Pembeli Snapshot',
            'address_snapshot' => ['text' => 'Jl. Melati 10', 'landmark' => 'Sebelah toko bunga'],
            'subtotal' => 47000, 'promo_code' => 'HEMAT', 'promo_discount' => 2000,
            'total_estimate' => 45000, 'total_weight_grams' => 350,
        ]);
        $order->items()->createMany([
            [
                'name' => 'Menu Snapshot A', 'base_price' => 18000, 'unit_price' => 18000, 'options_extra' => 500,
                'quantity' => 2, 'line_total' => 37000, 'weight_grams' => 200,
                'options' => [['group' => 'Level pedas', 'name' => 'Level 3']], 'notes' => 'Bumbu dipisah',
            ],
            [
                'name' => 'Menu Snapshot B', 'base_price' => 10000, 'unit_price' => 10000, 'options_extra' => 0,
                'quantity' => 1, 'line_total' => 10000, 'weight_grams' => 150,
            ],
        ]);
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(Orders::class)->assertViewHas('orders', fn ($orders): bool => (int) $orders->first()->items_sum_quantity === 3);
    }

    public function test_select_all_is_limited_to_the_current_page_and_clears_when_pagination_changes(): void
    {
        $this->freezeTime();
        $orders = Order::factory()->count(21)->create();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $page = Livewire::test(Orders::class)->assertSee($orders->last()->code)->assertDontSee($orders->first()->code)
            ->call('selectPage');
        $this->assertCount(20, $page->get('selected'));
        $page->call('nextPage')->assertSet('selected', [])->assertSee($orders->first()->code);
    }

    public function test_pagination_shows_every_order_once_in_newest_order_and_can_return_to_the_previous_page(): void
    {
        $this->freezeTime();
        $orders = Order::factory()->count(41)->create();
        $newestIds = $orders->reverse()->modelKeys();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $page = Livewire::test(Orders::class)
            ->assertViewHas('orders', fn ($orders): bool => $orders->total() === 41
                && $orders->getCollection()->modelKeys() === array_slice($newestIds, 0, 20));
        $page->call('nextPage')
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 2
                && $orders->getCollection()->modelKeys() === array_slice($newestIds, 20, 20))
            ->call('selectPage')
            ->assertSet('selected', array_map(strval(...), array_slice($newestIds, 20, 20)));
        $page->call('nextPage')->assertSet('selected', [])
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 3
                && $orders->getCollection()->modelKeys() === array_slice($newestIds, 40));
        $page->call('previousPage')
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 2
                && $orders->getCollection()->modelKeys() === array_slice($newestIds, 20, 20));
    }

    public function test_search_and_status_filters_reset_pagination_and_selection_to_the_first_page(): void
    {
        $this->freezeTime();
        $orders = Order::factory()->count(21)->create(['status' => OrderStatus::Processing]);
        $cancelled = Order::factory()->create(['status' => OrderStatus::Cancelled]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $page = Livewire::test(Orders::class)->call('nextPage')->call('selectPage')
            ->set('statusFilter', 'batal')->call('applyFilters')->assertHasNoErrors()
            ->assertSet('selected', [])
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 1
                && $orders->getCollection()->modelKeys() === [$cancelled->id]);
        $page->call('clearFilters')
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 1 && $orders->total() === 22)
            ->call('nextPage')->call('selectPage')
            ->set('search', $orders->first()->code)->assertHasNoErrors()
            ->assertSet('selected', [])
            ->assertViewHas('orders', fn ($results): bool => $results->currentPage() === 1
                && $results->getCollection()->modelKeys() === [$orders->first()->id]);
    }

    public static function pageSizes(): array
    {
        return ['10 orders' => [10], '20 orders' => [20], '50 orders' => [50], '100 orders' => [100]];
    }

    #[DataProvider('pageSizes')]
    public function test_changing_page_size_resets_pagination_and_selection_and_preserves_filters(int $size): void
    {
        $this->freezeTime();
        $orders = Order::factory()->count(101)->create(['status' => OrderStatus::Processing]);
        Order::factory()->create(['status' => OrderStatus::Cancelled]);
        $expectedIds = array_slice($orders->reverse()->modelKeys(), 0, $size);
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Orders::class)->set('statusFilter', 'diproses')->call('applyFilters')
            ->call('nextPage')->call('selectPage')
            ->set('pageSize', (string) $size)->call('applyPageSize')->assertHasNoErrors()
            ->assertSet('selected', [])->assertSet('filters.status', 'diproses')
            ->assertViewHas('orders', fn ($orders): bool => $orders->currentPage() === 1
                && $orders->total() === 101 && $orders->perPage() === $size
                && $orders->getCollection()->modelKeys() === $expectedIds)
            ->call('selectPage')->assertSet('selected', array_map(strval(...), $expectedIds));
    }

    public function test_unsupported_page_size_does_not_change_the_applied_limit(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Orders::class)->set('pageSize', '500')->call('applyPageSize')
            ->assertHasErrors('pageSize')->assertSee('Pilih 10, 20, 50, atau 100 pesanan per halaman.')
            ->assertSet('perPage', 20)
            ->assertViewHas('orders', fn ($orders): bool => $orders->perPage() === 20);
    }

    public function test_bulk_status_update_accepts_all_selected_orders_on_a_larger_page(): void
    {
        $this->freezeTime();
        $orders = Order::factory()->count(51)->create();
        $this->actingAs(Admin::factory()->create(), 'admin');

        Livewire::test(Orders::class)->set('pageSize', '50')->call('applyPageSize')
            ->call('selectPage')->set('newStatus', 'diproses')->call('updateSelectedStatus')
            ->assertHasNoErrors()->assertSet('selected', []);

        $this->assertSame(50, Order::query()->where('status', 'diproses')->count());
        $this->assertSame(OrderStatus::Ordered, $orders->first()->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 50);
    }

    public function test_optional_demo_seeder_is_repeatable_and_preserves_existing_orders(): void
    {
        $existing = Order::factory()->create(['code' => 'HLU-0001']);
        $this->seed(OrderDemoSeeder::class);
        $this->seed(OrderDemoSeeder::class);
        $this->assertDatabaseCount('orders', 21);
        $this->assertDatabaseCount('order_items', 20);
        $this->assertSame('HLU-0001', $existing->refresh()->code);
        $this->assertSame(21, StoreSetting::query()->sole()->order_sequence);
    }
}
