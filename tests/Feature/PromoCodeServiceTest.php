<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\PromoCodeService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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

    public function test_new_customer_rule_requires_account_feature_and_uses_account_history(): void
    {
        $this->freezeTime();
        $this->promo(['new_customers_only' => true]);
        $service = app(PromoCodeService::class);
        $customer = Customer::factory()->create();
        $this->assertFalse($service->validate('HEMAT10', 10000, '6281234567890', customer: $customer)['valid']);
        config(['features.customer_accounts' => true]);
        $this->assertFalse($service->validate('HEMAT10', 10000, '6281234567890')['valid']);
        $this->assertTrue($service->validate('HEMAT10', 10000, '6281234567890', customer: $customer)['valid']);
        $order = Order::factory()->create(['customer_id' => $customer->id, 'customer_phone' => '6281234567890', 'subtotal' => 10000]);
        $this->assertTrue($service->applyToOrder('HEMAT10', $order)['valid']);
        $this->assertFalse($service->validate('HEMAT10', 10000, '6281234567899', customer: $customer)['valid']);
        $freshAccount = Customer::factory()->create();
        $this->assertTrue($service->validate('HEMAT10', 10000, '6281234567899', customer: $freshAccount)['valid']);
    }
}
