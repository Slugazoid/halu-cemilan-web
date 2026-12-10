<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data contoh pesanan hanya untuk lingkungan local atau testing.');
        }

        DB::transaction(function (): void {
            $store = StoreSetting::query()->lockForUpdate()->findOrFail(StoreSetting::SINGLETON_ID);

            $statuses = OrderStatus::cases();

            for ($index = 0; $index < 20; $index++) {
                $status = $statuses[$index % count($statuses)];
                $key = '00000000-0000-4000-8000-'.str_pad((string) ($index + 1), 12, '0', STR_PAD_LEFT);

                if (Order::query()->where('idempotency_key', $key)->exists()) {
                    continue;
                }

                $store->order_sequence++;
                $code = $store->order_code_prefix.'-'.str_pad((string) $store->order_sequence, 4, '0', STR_PAD_LEFT);

                while (Order::query()->where('code', $code)->exists()) {
                    $store->order_sequence++;
                    $code = $store->order_code_prefix.'-'.str_pad((string) $store->order_sequence, 4, '0', STR_PAD_LEFT);
                }

                $order = Order::factory()->create([
                    'code' => $code,
                    'idempotency_key' => $key,
                    'customer_name' => 'Pelanggan Contoh '.($index + 1),
                    'customer_phone' => '628120000'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'status' => $status,
                    'status_changed_at' => $status === OrderStatus::Ordered ? null : now()->subHours($index),
                    'created_at' => now()->subDays($index),
                    'notes' => 'Data contoh untuk pengujian admin.',
                ]);

                $order->items()->create([
                    'name' => 'Basreng Contoh 100 g',
                    'base_price' => 15000, 'unit_price' => 15000, 'options_extra' => 0,
                    'quantity' => 1, 'line_total' => 15000, 'weight_grams' => 100,
                    'options' => [['group' => 'Level pedas', 'name' => 'Sedang', 'extra_price' => 0]],
                    'notes' => 'Bumbu dipisah',
                ]);
            }

            $store->save();
        });
    }
}
