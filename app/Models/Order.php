<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Data pembeli, alamat, dan nilai pesanan adalah snapshot saat pesan dibuat.
 * Status operasional mengikuti arahan 27 November pada KAN-39.
 * Pada checkout guest, customer_id = null dan customer_phone (628…) jadi identitas.
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'status_changed_at' => 'datetime',
            'address_snapshot' => 'array',
            'subtotal' => 'integer',
            'promo_discount' => 'integer',
            'total_estimate' => 'integer',
            'total_weight_grams' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
