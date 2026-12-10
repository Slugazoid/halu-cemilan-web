<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\PhoneNumber;
use Illuminate\View\View;

class AdminBuyerController extends Controller
{
    public function show(string $phone): View
    {
        abort_unless(PhoneNumber::normalize($phone) === $phone, 404);
        $orders = Order::query()->where('customer_phone', $phone);

        return view('admin.buyers.show', [
            'buyer' => (clone $orders)->latest('created_at')->latest('id')->firstOrFail(),
            'ordersCount' => $orders->count(),
        ]);
    }
}
