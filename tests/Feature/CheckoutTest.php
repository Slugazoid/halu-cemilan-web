<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\District;
use App\Models\MenuItem;
use App\Models\MenuOptionGroup;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Village;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Alur pesan tanpa akun: keranjang → tinjau → pesanan HC-xxxx → WhatsApp. */
class CheckoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Province::updateOrCreate(['code' => '32'], ['name' => 'Jawa Barat']);
        Regency::updateOrCreate(['code' => '3201'], ['province_code' => '32', 'name' => 'Bandung']);
        District::updateOrCreate(['code' => '320101'], ['regency_code' => '3201', 'name' => 'Coblong']);
        Village::updateOrCreate(['code' => '3201010001'], ['district_code' => '320101', 'name' => 'Dago', 'postal_code' => '40135']);
    }

    private function menu(string $slug = 'basreng-original'): MenuItem
    {
        return MenuItem::query()->where('slug', $slug)->firstOrFail();
    }

    private function payload(array $override = []): array
    {
        $menu = $this->menu();

        return array_replace_recursive([
            'items' => [['menu_id' => $menu->id, 'name' => $menu->name, 'quantity' => 2, 'expected_price' => $menu->price]],
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'address' => [
                'province_code' => '32', 'regency_code' => '3201', 'district_code' => '320101', 'village_code' => '3201010001',
                'postal_code' => '40135', 'street_address' => 'Jl. Dago No. 1', 'landmark' => 'Dekat masjid',
            ],
            'idempotency_key' => '11111111-1111-4111-8111-111111111111',
        ], $override);
    }

    private function variantMenu(): MenuItem
    {
        $menu = $this->menu();
        $group = MenuOptionGroup::create(['menu_item_id' => $menu->id, 'name' => 'Level pedas', 'is_required' => true, 'sort_order' => 0]);
        $group->options()->createMany([
            ['name' => 'Level 1', 'extra_price' => 0, 'extra_weight_grams' => 0, 'sort_order' => 0],
            ['name' => 'Level 3', 'extra_price' => 2000, 'extra_weight_grams' => 10, 'sort_order' => 1],
        ]);

        return $menu->refresh();
    }

    public function test_checkout_page_is_noindex_and_cart_ui_is_on_storefront(): void
    {
        $this->get(route('store.checkout'))->assertOk()->assertSee('noindex', false)->assertSee('data-checkout-form', false);
        $this->get('/')->assertOk()->assertSee('data-cart-open', false)->assertSee('data-cart-panel', false)
            ->assertSee('data-variant-dialog', false)->assertSee('data-detail-dialog', false);
    }

    public function test_menu_options_endpoint_lists_variants_and_hides_unavailable_menu(): void
    {
        $menu = $this->variantMenu();

        $this->getJson(route('store.menu.options', $menu))->assertOk()
            ->assertJsonPath('option_groups.0.name', 'Level pedas')
            ->assertJsonPath('option_groups.0.options.1.extra_price', 2000);

        $menu->update(['is_available' => false]);
        $this->getJson(route('store.menu.options', $menu))->assertNotFound();
    }

    public function test_menu_options_endpoint_includes_detail_and_promo_info_for_dialogs(): void
    {
        $menu = $this->variantMenu();
        $menu->update(['description' => 'Makaroni kriuk pedas.']);
        $endsAt = now()->addDays(10)->startOfSecond();
        $discount = Discount::create([
            'name' => 'Promo Desember', 'type' => 'percent', 'value' => 10, 'is_active' => true,
            'starts_at' => now()->subDay(), 'ends_at' => $endsAt,
        ]);
        $discount->menuItems()->attach($menu);

        $this->getJson(route('store.menu.options', $menu->refresh()))->assertOk()
            ->assertJsonPath('category', $menu->category->name)
            ->assertJsonPath('description', 'Makaroni kriuk pedas.')
            ->assertJsonPath('badge', '-10%')
            ->assertJsonPath('base_price', $menu->price)
            ->assertJsonPath('promo_ends_at', $endsAt->toIso8601String());
    }

    public function test_menu_options_endpoint_has_no_promo_fields_without_discount(): void
    {
        $this->getJson(route('store.menu.options', $this->variantMenu()))->assertOk()
            ->assertJsonPath('badge', null)
            ->assertJsonPath('promo_ends_at', null);
    }

    public function test_review_recalculates_price_on_the_server(): void
    {
        $menu = $this->menu();
        $payload = $this->payload(['items' => [['expected_price' => 1]]]);

        $response = $this->postJson(route('store.checkout.review'), ['items' => $payload['items']])->assertOk();

        $response->assertJsonPath('subtotal', $menu->price * 2)->assertJsonPath('lines.0.unit_total', $menu->price);
    }

    public function test_order_is_created_with_sequential_code_and_whatsapp_link(): void
    {
        $menu = $this->menu();

        $first = $this->postJson(route('store.checkout.store'), $this->payload())->assertCreated();
        $first->assertJsonPath('order_code', 'HC-0001');
        $second = $this->postJson(route('store.checkout.store'), $this->payload(['idempotency_key' => '22222222-2222-4222-8222-222222222222']))->assertCreated();
        $second->assertJsonPath('order_code', 'HC-0002');

        $order = Order::query()->where('code', 'HC-0001')->firstOrFail();
        $this->assertSame($menu->price * 2, $order->subtotal);
        $this->assertSame('Jawa Barat', $order->address_snapshot['province']);
        $this->assertNull($order->customer_id);

        $url = $first->json('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/628', $url);
        $this->assertStringContainsString('HC-0001', rawurldecode($url));
        $this->assertStringContainsString('Budi', rawurldecode($url));
    }

    public function test_same_idempotency_key_returns_the_same_order(): void
    {
        $this->postJson(route('store.checkout.store'), $this->payload())->assertCreated();
        $this->postJson(route('store.checkout.store'), $this->payload())->assertOk()->assertJsonPath('order_code', 'HC-0001');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_required_variant_must_be_chosen_and_extra_is_priced_by_server(): void
    {
        $menu = $this->variantMenu();
        $group = $menu->optionGroups()->with('options')->first();
        $level3 = $group->options->firstWhere('name', 'Level 3');

        $this->postJson(route('store.checkout.store'), $this->payload())->assertStatus(422);

        $items = [['menu_id' => $menu->id, 'name' => $menu->name, 'quantity' => 1, 'expected_price' => $menu->price + 2000, 'options' => [['group_id' => $group->id, 'option_id' => $level3->id]]]];
        $this->postJson(route('store.checkout.store'), $this->payload(['items' => $items]))->assertCreated();

        $this->assertSame($menu->price + 2000, Order::query()->firstOrFail()->subtotal);
    }

    public function test_price_change_or_hidden_menu_needs_approval_then_can_be_accepted(): void
    {
        $menu = $this->menu();
        $stale = $this->payload();
        $menu->update(['price' => $menu->price + 1000]);

        $this->postJson(route('store.checkout.store'), $stale)
            ->assertStatus(409)->assertJsonPath('error_code', 'changes_require_approval')->assertJsonStructure(['changes', 'review']);
        $this->assertDatabaseCount('orders', 0);

        $this->postJson(route('store.checkout.store'), $stale + ['accept_changes' => true])->assertCreated();
        $this->assertSame($menu->price * 2, Order::query()->firstOrFail()->subtotal);

        $menu->update(['is_visible' => false]);
        $this->postJson(route('store.checkout.store'), $this->payload(['idempotency_key' => '33333333-3333-4333-8333-333333333333', 'accept_changes' => true]))
            ->assertStatus(422);
    }

    public function test_promo_is_applied_and_invalid_promo_needs_approval(): void
    {
        PromoCode::query()->create(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10, 'max_discount' => 5000, 'starts_at' => now()->subDay(), 'is_active' => true]);
        $menu = $this->menu();

        $this->postJson(route('store.checkout.store'), $this->payload(['promo_code' => 'hemat10']))->assertCreated();
        $order = Order::query()->firstOrFail();
        $this->assertSame('HEMAT10', $order->promo_code);
        $this->assertGreaterThan(0, $order->promo_discount);
        $this->assertSame($menu->price * 2 - $order->promo_discount, $order->total_estimate);

        $this->postJson(route('store.checkout.store'), $this->payload(['promo_code' => 'SALAH', 'idempotency_key' => '44444444-4444-4444-8444-444444444444']))
            ->assertStatus(409)->assertJsonPath('error_code', 'changes_require_approval');
    }

    public function test_validation_rejects_bad_phone_and_mismatched_region_chain(): void
    {
        $this->postJson(route('store.checkout.store'), $this->payload(['customer_phone' => '123']))
            ->assertStatus(422)->assertJsonValidationErrors('customer_phone');

        Province::updateOrCreate(['code' => '31'], ['name' => 'DKI Jakarta']);
        $this->postJson(route('store.checkout.store'), $this->payload(['address' => ['province_code' => '31']]))->assertStatus(422);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_sent_page_requires_signed_url(): void
    {
        $this->postJson(route('store.checkout.store'), $this->payload())->assertCreated();

        $this->get('/terkirim/HC-0001')->assertForbidden();
        $this->get(URL::signedRoute('store.sent', ['order' => 'HC-0001']))->assertOk()
            ->assertSee('Pesanan siap')->assertSee('HC-0001')->assertSee('wa.me', false)->assertSee('noindex', false);
    }
}
