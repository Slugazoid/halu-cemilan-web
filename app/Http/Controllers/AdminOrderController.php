<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function show(Order $order): View
    {
        $order->load('items');
        $phone = PhoneNumber::normalize($order->customer_phone);
        $whatsappUrl = $phone === null ? null : 'https://wa.me/'.$phone.'?text='.rawurlencode('Halo '.$order->customer_name.', terkait pesanan '.$order->code.'.');

        return view('admin.orders.show', [
            'order' => $order,
            'phoneDisplay' => $phone === null ? ($order->customer_phone ?: 'Nomor tidak tersedia') : PhoneNumber::display($phone),
            'whatsappUrl' => $whatsappUrl,
            'mapsUrl' => $this->mapsUrl($order->address_snapshot ?? []),
            'statuses' => OrderStatus::cases(),
            'history' => ActivityLog::query()->where('subject_type', $order->getMorphClass())
                ->where('subject_id', $order->id)->where('action', 'order.status_changed')
                ->with('admin')->latest('id')->get(),
        ]);
    }

    public function update(UpdateOrderStatusRequest $request, Order $order, OrderStatusService $service): RedirectResponse
    {
        $service->update([$order->id], OrderStatus::from($request->validated('status')), $request->user('admin'));

        return to_route('admin.pesanan.show', $order->code)->with('status', 'Status pesanan disimpan.');
    }

    /** @param array<string, mixed> $address */
    private function mapsUrl(array $address): ?string
    {
        $coordinates = Validator::make($address, [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        if ($coordinates->passes()) {
            $point = (float) $address['latitude'].','.(float) $address['longitude'];

            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($point);
        }

        $link = Validator::make($address, ['maps_url' => ['required', 'string', 'url:https', 'max:2048']]);

        return $link->passes() ? $address['maps_url'] : null;
    }
}
