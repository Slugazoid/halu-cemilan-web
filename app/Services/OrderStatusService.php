<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    /** @param list<int|string> $ids */
    public function update(array $ids, OrderStatus $status, Admin $admin): int
    {
        Gate::forUser($admin)->authorize('manage-orders');
        $ids = array_values(array_unique($ids));

        return DB::transaction(function () use ($ids, $status, $admin): int {
            $orders = Order::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();

            if ($orders->count() !== count($ids)) {
                throw ValidationException::withMessages(['selected' => 'Sebagian pesanan tidak ditemukan. Muat ulang daftar pesanan.']);
            }

            $changed = 0;

            foreach ($orders as $order) {
                if ($order->status === $status) {
                    continue;
                }

                $previous = $order->status;
                $order->forceFill(['status' => $status, 'status_changed_at' => now()])->save();
                ActivityLog::query()->create([
                    'admin_id' => $admin->id,
                    'action' => 'order.status_changed',
                    'subject_type' => $order->getMorphClass(),
                    'subject_id' => $order->id,
                    'properties' => ['from' => $previous->value, 'to' => $status->value],
                ]);
                $changed++;
            }

            return $changed;
        }, 3);
    }
}
