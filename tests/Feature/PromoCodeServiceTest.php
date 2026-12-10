<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\PromoCodeService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PromoCodeServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function promo(array $attributes = []): PromoCode
    {
        return PromoCode::query()->create(array_merge(['code' => 'HEMAT10', 'type' => 'percent', 'value' => 10,
            'max_discount' => 5000, 'starts_at' => now()->subDay(), 'is_active' => true], $attributes));
    }

    public function test_preview_caps_percentage_uses_normalized_phone_and_never_spends_quota(): void
    {
        $this->freezeTime();
        $promo = $this->promo(['quota' => 1]);
        $result = app(PromoCodeService::class)->validate(' hemat10 ', 100000, '081234567890');
        $this->assertSame(['valid' => true, 'promo_code_id' => $promo->id, 'discount' => 5000, 'reason' => null], $result);
        $this->assertSame(0, $promo->refresh()->used_count);
        $promo->update(['type' => 'fixed', 'value' => 10000]);
        $this->assertSame(1000, app(PromoCodeService::class)->validate('HEMAT10', 1000, '6281234567890')['discount']);
    }

    public function test_rejection_reasons_cover_period_flags_subtotal_quota_and_phone(): void
    {
        $this->freezeTime();
        $promo = $this->promo();
        $service = app(PromoCodeService::class);
        $this->assertFalse($service->validate('UNKNOWN', 10000, '6281234567890')['valid']);
        $this->assertFalse($service->validate('HEMAT10', 10000, 'bad')['valid']);
        foreach ([['is_active' => false], ['is_active' => true, 'starts_at' => now()->addHour()],
            ['starts_at' => now()->subDay(), 'ends_at' => now()],
            ['ends_at' => null, 'min_spend' => 20000], ['min_spend' => null, 'quota' => 1, 'used_count' => 1]] as $changes) {
            $promo->update($changes);
            $result = $service->validate('HEMAT10', 10000, '6281234567890');
            $this->assertFalse($result['valid']);
            $this->assertSame(0, $result['discount']);
            $this->assertNotEmpty($result['reason']);
        }
    }

    public function test_apply_is_atomic_idempotent_and_cancelled_order_keeps_quota_and_wa_limit(): void
    {
        $this->freezeTime();
        $promo = $this->promo(['quota' => 2]);
        $order = Order::factory()->create(['customer_phone' => '6281234567890', 'subtotal' => 20000, 'total_estimate' => 20000]);
        $service = app(PromoCodeService::class);
        $this->assertTrue($service->applyToOrder('hemat10', $order)['valid']);
        $this->assertSame(1, $promo->refresh()->used_count);
        $this->assertSame(18000, $order->refresh()->total_estimate);
        $this->assertSame(2000, $order->promo_discount);
        $this->assertTrue($service->applyToOrder('hemat10', $order)['valid']);
        $this->assertSame(1, $promo->refresh()->used_count);
        $order->update(['status' => OrderStatus::Cancelled]);
        $this->assertFalse($service->validate('HEMAT10', 20000, '081234567890')['valid']);
        $other = Order::factory()->create(['customer_phone' => '6281234567891', 'subtotal' => 20000]);
        $this->assertTrue($service->applyToOrder('HEMAT10', $other)['valid']);
        $third = Order::factory()->create(['customer_phone' => '6281234567892', 'subtotal' => 20000, 'promo_discount' => 0]);
        $this->assertFalse($service->applyToOrder('HEMAT10', $third)['valid']);
        $this->assertSame(2, $promo->refresh()->used_count);
        $this->assertNull($third->refresh()->promo_code_id);
    }

    public static function phoneFormats(): array
    {
        return ['local' => ['081234567890'], 'international' => ['6281234567890'], 'with country prefix' => ['+62 812-3456-7890']];
    }

    #[DataProvider('phoneFormats')]
    public function test_new_customer_promo_accepts_unused_whatsapp_without_account(string $phone): void
    {
        $this->freezeTime();
        config(['features.customer_accounts' => false]);
        $promo = $this->promo(['new_customers_only' => true]);
        $service = app(PromoCodeService::class);

        $result = $service->validate('HEMAT10', 10000, $phone);

        $this->assertSame(['valid' => true, 'promo_code_id' => $promo->id, 'discount' => 1000, 'reason' => null], $result);
        $this->assertSame(0, $promo->refresh()->used_count);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    #[DataProvider('phoneFormats')]
    public function test_new_customer_promo_rejects_whatsapp_with_prior_order_without_any_promo(string $phone): void
    {
        $this->freezeTime();
        $promo = $this->promo(['new_customers_only' => true]);
        Order::factory()->create(['customer_phone' => '6281234567890', 'promo_code_id' => null]);

        $result = app(PromoCodeService::class)->validate('HEMAT10', 10000, $phone);

        $this->assertSame(['valid' => false, 'promo_code_id' => null, 'discount' => 0,
            'reason' => 'Kode promo hanya untuk nomor WhatsApp yang belum pernah memesan.'], $result);
        $this->assertSame(0, $promo->refresh()->used_count);
    }

    public function test_cancelled_order_still_disqualifies_whatsapp_from_new_customer_promo(): void
    {
        $this->freezeTime();
        $promo = $this->promo(['new_customers_only' => true]);
        Order::factory()->create(['customer_phone' => '6281234567890', 'status' => OrderStatus::Cancelled]);

        $result = app(PromoCodeService::class)->validate('HEMAT10', 10000, '081234567890');

        $this->assertFalse($result['valid']);
        $this->assertSame('Kode promo hanya untuk nomor WhatsApp yang belum pernah memesan.', $result['reason']);
        $this->assertSame(0, $promo->refresh()->used_count);
    }

    public function test_new_customer_promo_applies_to_first_guest_order_and_rejects_later_order(): void
    {
        $this->freezeTime();
        config(['features.customer_accounts' => false]);
        $promo = $this->promo(['new_customers_only' => true]);
        $order = Order::factory()->create(['customer_phone' => '6281234567890', 'subtotal' => 10000, 'total_estimate' => 10000]);
        $service = app(PromoCodeService::class);

        $this->assertTrue($service->applyToOrder('HEMAT10', $order)['valid']);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_id' => null, 'promo_code_id' => $promo->id,
            'promo_discount' => 1000, 'total_estimate' => 9000]);
        $this->assertSame(1, $promo->refresh()->used_count);
        $this->assertTrue($service->applyToOrder('HEMAT10', $order)['valid']);
        $this->assertSame(1, $promo->refresh()->used_count);
        $this->assertTrue($service->validate('HEMAT10', 10000, '6281234567899')['valid']);
        $later = Order::factory()->create(['customer_phone' => '6281234567890', 'subtotal' => 10000, 'total_estimate' => 10000]);
        $this->assertFalse($service->applyToOrder('HEMAT10', $later)['valid']);
        $this->assertDatabaseHas('orders', ['id' => $later->id, 'promo_code_id' => null, 'promo_discount' => 0, 'total_estimate' => 10000]);
        $this->assertSame(1, $promo->refresh()->used_count);
    }

    public function test_apply_rechecks_whatsapp_history_after_a_successful_preview(): void
    {
        $this->freezeTime();
        $promo = $this->promo(['new_customers_only' => true]);
        $service = app(PromoCodeService::class);
        $this->assertTrue($service->validate('HEMAT10', 10000, '081234567890')['valid']);
        Order::factory()->create(['customer_phone' => '6281234567890']);
        $order = Order::factory()->create(['customer_phone' => '6281234567890', 'subtotal' => 10000, 'total_estimate' => 10000]);

        $result = $service->applyToOrder('HEMAT10', $order);

        $this->assertFalse($result['valid']);
        $this->assertSame('Kode promo hanya untuk nomor WhatsApp yang belum pernah memesan.', $result['reason']);
        $this->assertSame(0, $promo->refresh()->used_count);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'promo_code_id' => null, 'promo_discount' => 0, 'total_estimate' => 10000]);
    }
}
