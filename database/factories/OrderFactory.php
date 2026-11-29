<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'HC-'.fake()->unique()->numerify('######'),
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('62812########'),
            'address_snapshot' => [
                'text' => 'Jl. Contoh No. 10, Bandung',
                'province' => 'Jawa Barat', 'city' => 'Bandung', 'postal_code' => '40100',
                'notes' => 'Pagar hijau',
            ],
            'subtotal' => 15000,
            'promo_discount' => 0,
            'total_estimate' => 15000,
            'total_weight_grams' => 100,
            'idempotency_key' => (string) Str::uuid(),
            'status' => OrderStatus::Ordered,
            'source' => 'direct',
        ];
    }
}
