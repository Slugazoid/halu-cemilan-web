<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Buyers;
use App\Livewire\Admin\Orders;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminBuyersTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['owner'])]
    #[TestWith(['staff'])]
    public function test_owner_and_staff_can_open_buyers_and_their_orders(string $role): void
    {
        $this->actingAs(Admin::factory()->create(['role' => $role]), 'admin');
        $order = Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Budi']);

        $this->get(route('admin.pelanggan'))->assertOk()->assertSeeLivewire(Buyers::class);
        $this->get(route('admin.pelanggan.show', $order->customer_phone))->assertOk()
            ->assertSee('Budi')->assertSee($order->code)->assertSeeLivewire(Orders::class);
    }

    public function test_buyers_come_from_guest_orders_and_use_the_latest_name_and_all_order_statuses(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Nama Lama', 'created_at' => now()->subDays(2)]);
        $latest = Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Nama Terakhir', 'created_at' => now()]);
        Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Impor Lama', 'status' => OrderStatus::Cancelled, 'created_at' => now()->subDay()]);
        Order::factory()->create(['customer_phone' => '6281234567891', 'customer_name' => 'Nama Terakhir', 'created_at' => now()->subDay()]);
        Customer::factory()->create(['name' => 'Belum Pernah Pesan']);

        Livewire::test(Buyers::class)->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 2
            && $buyers->first()->id === $latest->id
            && $buyers->first()->customer_name === 'Nama Terakhir'
            && (int) $buyers->first()->orders_count === 3)
            ->assertDontSee('Belum Pernah Pesan')->assertDontSee('Nama Lama')->assertDontSee('Impor Lama');
    }

    public function test_orders_with_the_same_time_use_the_last_inserted_name(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Budi Lama', 'created_at' => now()]);
        $latest = Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Budi Baru', 'created_at' => now()]);

        Livewire::test(Buyers::class)->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 1 && $buyers->first()->id === $latest->id);
    }

    public function test_live_search_uses_latest_name_and_phone_formats_without_reducing_order_counts(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->count(2)->create(['customer_phone' => '6281234567890', 'customer_name' => 'Budi Santoso']);
        Order::factory()->create(['customer_phone' => '6281399999999', 'customer_name' => 'Sari']);

        $list = Livewire::test(Buyers::class);
        foreach (['bUdI', '0812-3456-7890', '+62 812 3456 7890', '8123456', '34567890'] as $search) {
            $list->set('search', $search)->assertHasNoErrors()
                ->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 1 && (int) $buyers->first()->orders_count === 2);
        }
        $list->set('search', 'tidak ditemukan')->assertSee('Tidak ada pelanggan yang cocok.')
            ->call('clearFilters')->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 2);
    }

    public function test_order_count_sorting_and_pagination_count_buyers_instead_of_orders(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->create(), 'admin');
        for ($i = 1; $i <= 35; $i++) {
            Order::factory()->create(['customer_phone' => '628120000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'customer_name' => 'Pelanggan '.$i]);
        }
        Order::factory()->count(2)->create(['customer_phone' => '6281200000001', 'customer_name' => 'Pelanggan 1']);

        $list = Livewire::test(Buyers::class)->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 35 && $buyers->count() === 20)
            ->set('pageSize', '10')->call('applyPageSize')
            ->set('sort', 'terbanyak')->call('applyFilters')
            ->assertViewHas('buyers', fn ($buyers) => $buyers->count() === 10 && $buyers->first()->customer_phone === '6281200000001')
            ->set('jumpPage', '4')->call('jumpToPage')->assertDispatched('buyer-page-jumped')
            ->assertViewHas('buyers', fn ($buyers) => $buyers->currentPage() === 4 && $buyers->count() === 5);

        $list->set('search', 'Pelanggan 1')->assertViewHas('buyers', fn ($buyers) => $buyers->currentPage() === 1 && $buyers->total() === 11)
            ->set('sort', 'tersedikit')->call('applyFilters')->assertViewHas('buyers', fn ($buyers) => (int) $buyers->first()->orders_count === 1);

        foreach (['0', '3', '1.5', 'abc'] as $page) {
            $list->set('jumpPage', $page)->call('jumpToPage')->assertHasErrors('jumpPage');
        }
        $list->set('pageSize', '999')->call('applyPageSize')->assertHasErrors('pageSize');
        $list->set('sort', 'bad column')->call('applyFilters')->assertHasErrors('sort');
        $list->set('search', str_repeat('a', 101))->assertHasErrors('search');
    }

    public function test_history_filters_and_bulk_status_actions_stay_with_the_selected_buyer(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $own = Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => 'Budi']);
        $other = Order::factory()->create(['customer_phone' => '6281234567891', 'customer_name' => 'Sari']);
        $list = Livewire::test(Orders::class, ['buyerPhone' => $own->customer_phone])
            ->assertSee($own->code)->assertDontSee($other->code)
            ->set('search', $other->code)->assertViewHas('orders', fn ($orders) => $orders->total() === 0)
            ->call('clearFilters')->assertViewHas('orders', fn ($orders) => $orders->total() === 1)
            ->set('selected', [(string) $own->id])->set('newStatus', 'diproses')->call('updateSelectedStatus')->assertHasNoErrors();
        $this->assertSame(OrderStatus::Processing, $own->refresh()->status);

        $list->set('selected', [(string) $other->id])->set('newStatus', 'batal')->call('updateSelectedStatus')->assertForbidden();
        $this->assertSame(OrderStatus::Ordered, $other->refresh()->status);
    }

    public function test_buyer_scope_cannot_be_changed_by_a_livewire_request(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->create(['customer_phone' => '6281234567890']);
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Orders::class, ['buyerPhone' => '6281234567890'])->set('buyerPhone', null);
    }

    public function test_guests_and_customer_logins_cannot_read_buyer_information(): void
    {
        Order::factory()->create(['customer_phone' => '6281234567890']);
        $this->get(route('admin.pelanggan'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.pelanggan.show', '6281234567890'))->assertRedirectToRoute('admin.login');
        Livewire::test(Buyers::class)->assertForbidden();
        $this->actingAs(Customer::factory()->create(), 'customer')->get(route('admin.pelanggan'))->assertRedirectToRoute('admin.login');
    }

    #[TestWith([['is_active' => false]])]
    #[TestWith([['must_change_password' => true]])]
    public function test_restricted_admins_cannot_read_buyers(array $attributes): void
    {
        $this->actingAs(Admin::factory()->create($attributes), 'admin');
        Livewire::test(Buyers::class)->assertForbidden();
    }

    public function test_unknown_or_noncanonical_buyer_numbers_return_404(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->create(['customer_phone' => '6281234567890']);
        $this->get(route('admin.pelanggan.show', '6281399999999'))->assertNotFound();
        $this->get('/admin/pelanggan/081234567890')->assertNotFound();
    }

    public function test_buyer_names_are_escaped_and_search_wildcards_are_literal(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Order::factory()->create(['customer_phone' => '6281234567890', 'customer_name' => '<script>alert(1)</script> 50%_']);
        Order::factory()->create(['customer_phone' => '6281234567891', 'customer_name' => 'Pelanggan Lain']);

        $list = Livewire::test(Buyers::class)->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        foreach (['%', '_', '50%_'] as $search) {
            $list->set('search', $search)->assertViewHas('buyers', fn ($buyers) => $buyers->total() === 1);
        }
    }

    public function test_empty_store_explains_how_buyers_appear(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        Livewire::test(Buyers::class)->assertSee('Belum ada pelanggan. Data muncul setelah ada pesanan.');
    }
}
