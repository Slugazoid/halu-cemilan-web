<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Orders;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminOrderDetailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function roles(): array
    {
        return ['owner' => [true], 'staff' => [false]];
    }

    #[DataProvider('roles')]
    public function test_owner_and_staff_view_order_details_and_update_status(bool $owner): void
    {
        $this->freezeTime();
        $admin = $owner ? Admin::factory()->owner()->create() : Admin::factory()->create();
        $order = Order::factory()->create(['code' => 'HC-0123']);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.pesanan.show', $order->code))->assertOk()->assertSee('HC-0123');

        $this->put(route('admin.pesanan.update', $order->code), ['status' => 'diproses'])
            ->assertRedirectToRoute('admin.pesanan.show', $order->code)->assertSessionHasNoErrors();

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
        $this->get(route('admin.pesanan.show', $order->code))->assertRedirectToRoute('admin.login');
        $this->actingAs(Customer::factory()->create(), 'customer')
            ->put(route('admin.pesanan.update', $order->code), ['status' => 'selesai'])
            ->assertRedirectToRoute('admin.login');

        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
        Livewire::test(Orders::class)->assertForbidden();
    }

    public function test_deactivated_staff_cannot_use_livewire_or_http_updates(): void
    {
        $admin = Admin::factory()->create(['is_active' => false]);
        $order = Order::factory()->create();
        $this->actingAs($admin, 'admin');
        Livewire::test(Orders::class)->assertForbidden();
        $this->put(route('admin.pesanan.update', $order->code), ['status' => 'batal'])
            ->assertRedirectToRoute('admin.login');
        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
    }

    public function test_order_detail_renders_the_complete_snapshot(): void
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
        $this->get(route('admin.pesanan.show', $order->code))->assertOk()
            ->assertSee('Pembeli Snapshot')->assertSee('Jl. Melati 10')->assertSee('Sebelah toko bunga')
            ->assertSee('Menu Snapshot A × 2')->assertSee('Menu Snapshot B × 1')
            ->assertSee('Level pedas Level 3')->assertSee('Bumbu dipisah')
            ->assertSee('Rp 18.500')->assertSee('Rp 37.000')->assertSee('Rp 47.000')
            ->assertSee('HEMAT')->assertSee('Rp 2.000')->assertSee('Rp 45.000')->assertSee('350 g');
    }

    public function test_order_detail_renders_the_street_address_from_the_checkout_snapshot(): void
    {
        $order = Order::factory()->create([
            'address_snapshot' => [
                'recipient_name' => 'Penerima Checkout',
                'street_address' => 'Jl. Melati No. 10, RT 02/RW 05',
                'province_name' => 'Jawa Barat',
                'regency_name' => 'Kota Bandung',
                'district_name' => 'Sukajadi',
                'village_name' => 'Sukagalih',
                'postal_code' => '40163',
                'landmark' => 'Sebelah toko bunga',
            ],
        ]);

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.pesanan.show', $order->code))->assertOk()
            ->assertSee('Penerima Checkout')->assertSee('Jl. Melati No. 10, RT 02/RW 05')
            ->assertSee('Jawa Barat')->assertSee('Kota Bandung')->assertSee('Sukajadi')
            ->assertSee('Sukagalih')->assertSee('40163')->assertSee('Sebelah toko bunga');
    }

    public function test_order_details_escape_snapshot_content_and_link_to_the_buyers_whatsapp(): void
    {
        $order = Order::factory()->create([
            'customer_name' => '<script>alert(1)</script>',
            'customer_phone' => '081234567890',
            'address_snapshot' => ['text' => 'Jl. Melati 10', 'notes' => '<img src=x onerror=alert(1)>'],
            'notes' => 'Pesanan untuk keluarga',
            'promo_code' => 'CONTOH', 'promo_discount' => 1000, 'total_estimate' => 14000,
        ]);
        $order->items()->create([
            'name' => 'Basreng Lama', 'base_price' => 15000, 'unit_price' => 15000,
            'options_extra' => 0, 'quantity' => 1, 'line_total' => 15000, 'weight_grams' => 100,
            'options' => [['group' => 'Level pedas', 'name' => 'Sedang']],
            'notes' => 'Bumbu dipisah',
        ]);
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.pesanan.show', $order->code))->assertOk()
            ->assertSee('Basreng Lama')->assertSee('Bumbu dipisah')->assertSee('Jl. Melati 10')
            ->assertSee('Rp 14.000')->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;img', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    #[TestWith(['6281234567890', '0812-3456-7890', '6281234567890'])]
    #[TestWith(['081234567890', '0812-3456-7890', '6281234567890'])]
    #[TestWith(['+6281234567890', '0812-3456-7890', '6281234567890'])]
    #[TestWith(['salah', 'salah', null])]
    #[TestWith(['', 'Nomor tidak tersedia', null])]
    public function test_phone_display_uses_local_format_without_changing_saved_number_or_whatsapp_link(string $saved, string $display, ?string $destination): void
    {
        $order = Order::factory()->create(['customer_phone' => $saved]);
        $this->actingAs(Admin::factory()->create(), 'admin');

        $response = $this->get(route('admin.pesanan.show', $order->code))->assertOk()->assertSee($display);
        if ($destination !== null) {
            $response->assertSee('https://wa.me/'.$destination.'?text=', false);
        } else {
            $response->assertDontSee('https://wa.me/', false);
        }
        $this->assertSame($saved, $order->refresh()->customer_phone);
    }

    public function test_invalid_status_and_unknown_order_return_errors_without_changes(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->put(route('admin.pesanan.update', $order->code), ['status' => 'invalid'])
            ->assertSessionHasErrors('status');
        $this->get(route('admin.pesanan.show', 'HC-MISSING'))->assertNotFound();
        $this->assertSame(OrderStatus::Ordered, $order->refresh()->status);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public static function mapSnapshots(): array
    {
        return [
            'saved coordinates' => [
                ['latitude' => -6.885, 'longitude' => 107.613],
                'https://www.google.com/maps/search/?api=1&query=-6.885%2C107.613',
            ],
            'saved link' => [
                ['maps_url' => 'https://maps.app.goo.gl/Example'],
                'https://maps.app.goo.gl/Example',
            ],
            'no location' => [['text' => 'Bandung'], null],
            'invalid coordinates' => [['latitude' => -100, 'longitude' => 200], null],
            'partial location' => [['latitude' => -6.885], null],
            'unsafe link' => [['maps_url' => 'javascript:alert(1)'], null],
        ];
    }

    #[DataProvider('mapSnapshots')]
    public function test_order_detail_uses_the_saved_location_when_available(array $address, ?string $expectedUrl): void
    {
        $order = Order::factory()->create(['address_snapshot' => $address]);
        $response = $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.pesanan.show', $order->code))->assertOk()
            ->assertViewHas('mapsUrl', $expectedUrl);

        if ($expectedUrl !== null) {
            $response->assertSee('Buka lokasi pengiriman')->assertSee(e($expectedUrl), false);
        } else {
            $response->assertDontSee('Buka lokasi pengiriman');
        }
    }
}
