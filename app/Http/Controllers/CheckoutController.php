<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutNeedsApproval;
use App\Http\Requests\CheckoutRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\CheckoutService;
use App\Services\MenuPricingService;
use App\Support\OrderWhatsAppMessage;
use App\Support\SeoMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** Keranjang → checkout → pesanan → WhatsApp, tanpa akun pelanggan. */
class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    /** Langkah 1 (Figma: "Detail pesanan"): isi keranjang, ringkasan, dan kode promo. */
    public function cart(): View
    {
        $store = $this->storeSetting();

        return view('store.cart', [
            'store' => $store,
            'seo' => SeoMeta::page($store, 'Detail pesanan'),
            'noindex' => true,
        ]);
    }

    /** Langkah 2 (Figma: "Alamat kirim"). */
    public function show(): View
    {
        $store = $this->storeSetting();

        return view('store.checkout', [
            'store' => $store,
            'seo' => SeoMeta::page($store, 'Checkout'),
            'noindex' => true,
        ]);
    }

    /** Opsi/varian menu untuk dialog "Tambah ke keranjang". */
    public function menuOptions(MenuItem $menuItem, MenuPricingService $pricing): JsonResponse
    {
        abort_unless($menuItem->is_visible && $menuItem->is_available && $this->storeSetting()->is_published, 404);

        $menuItem->load('optionGroups.options', 'category');
        $price = $pricing->calculate($menuItem);
        $promo = $pricing->cardPricing($menuItem);

        return response()->json([
            'id' => $menuItem->id,
            'name' => $menuItem->name,
            'slug' => $menuItem->slug,
            'category' => $menuItem->category?->name,
            'description' => $menuItem->description,
            'photo_url' => $menuItem->photo_url,
            'photo_alt' => $menuItem->photo_alt_text,
            'badge' => $promo['badge'],
            'promo_ends_at' => $promo['ends_at']?->toIso8601String(),
            'base_price' => $price['base_price'],
            'unit_price' => $price['unit_price'],
            'weight_grams' => $menuItem->weight_grams,
            'option_groups' => $menuItem->optionGroups->map(fn ($group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'is_required' => $group->is_required,
                'options' => $group->options->map(fn ($option): array => [
                    'id' => $option->id,
                    'name' => $option->name,
                    'extra_price' => $option->extra_price,
                    'extra_weight_grams' => $option->extra_weight_grams,
                ])->all(),
            ])->all(),
        ]);
    }

    /** Pratinjau: hitung ulang keranjang dan kode promo tanpa menyimpan. */
    public function review(Request $request): JsonResponse
    {
        $this->storeSetting();
        $data = $request->validate([
            ...CheckoutRequest::itemRules(),
            'promo_code' => ['nullable', 'string', 'max:20'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
        ]);

        return response()->json($this->present($this->checkout->review($data['items'], $data['promo_code'] ?? null, $data['customer_phone'] ?? null)));
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $store = $this->storeSetting();

        if (blank($store->whatsapp_number)) {
            return response()->json(['message' => 'Pemesanan belum tersedia: nomor WhatsApp toko belum diatur.'], 422);
        }

        try {
            [$order, $created] = $this->checkout->place($request->validated());
        } catch (CheckoutNeedsApproval $approval) {
            return response()->json([
                'error_code' => 'changes_require_approval',
                'message' => $approval->getMessage(),
                'changes' => $approval->changes,
                'review' => $this->present($approval->review),
            ], 409);
        }

        return response()->json([
            'order_code' => $order->code,
            'whatsapp_url' => OrderWhatsAppMessage::for($order, $store)['url'],
            'sent_url' => URL::signedRoute('store.sent', ['order' => $order->code]),
        ], $created ? 201 : 200);
    }

    /** Halaman "Pesanan siap"; tautan bertanda tangan supaya kode pesanan tidak bisa ditebak orang lain. */
    public function sent(Order $order): View
    {
        $store = $this->storeSetting();
        $order->load('items');
        $whatsapp = blank($store->whatsapp_number) ? null : OrderWhatsAppMessage::for($order, $store);

        return view('store.sent', [
            'store' => $store,
            'order' => $order,
            'whatsappUrl' => $whatsapp['url'] ?? null,
            'whatsappText' => $whatsapp['text'] ?? null,
            'seo' => SeoMeta::page($store, 'Pesanan siap'),
            'noindex' => true,
        ]);
    }

    private function storeSetting(): StoreSetting
    {
        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
        abort_unless($store->is_published, 404);

        return $store;
    }

    /**
     * @param  array<string, mixed>  $review
     * @return array<string, mixed>
     */
    private function present(array $review): array
    {
        return [
            'lines' => array_map(fn (array $line): array => [
                'index' => $line['index'],
                'menu_id' => $line['menu_id'],
                'name' => $line['name'],
                'slug' => $line['slug'],
                'photo_url' => $line['photo_url'],
                'menu_weight_grams' => $line['menu_weight_grams'],
                'options' => $line['options'],
                'base_price' => $line['base_price'],
                'unit_price' => $line['unit_price'],
                'options_extra' => $line['options_extra'],
                'unit_total' => $line['unit_total'],
                'quantity' => $line['quantity'],
                'notes' => $line['notes'],
                'line_total' => $line['line_total'],
                'weight_grams' => $line['weight_grams'],
            ], $review['lines']),
            'gross_subtotal' => $review['gross_subtotal'],
            'product_discount' => $review['product_discount'],
            'subtotal' => $review['subtotal'],
            'promo' => $review['promo'],
            'total_estimate' => $review['total_estimate'],
            'total_weight_grams' => $review['total_weight_grams'],
            'changes' => $review['changes'],
        ];
    }
}
