<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutNeedsApproval;
use App\Models\District;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Province;
use App\Models\Regency;
use App\Models\Village;
use App\Support\OrderCode;
use App\Support\PhoneNumber;
use App\Support\Rupiah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Checkout tanpa akun. Server tidak memercayai harga/berat/ketersediaan dari browser:
 * semua dihitung ulang dari menu, varian, diskon, dan kode promo (BR-25, BR-39).
 */
class CheckoutService
{
    public function __construct(private MenuPricingService $pricing, private PromoCodeService $promos) {}

    /**
     * Hitung ulang keranjang tanpa menyimpan apa pun.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{lines: list<array<string, mixed>>, gross_subtotal: int, product_discount: int, subtotal: int, promo: array<string, mixed>, total_estimate: int, total_weight_grams: int, changes: list<array{type: string, message: string}>}
     */
    public function review(array $items, ?string $promoCode = null, ?string $phone = null): array
    {
        $menus = MenuItem::query()->orderable()
            ->with(['optionGroups.options', 'discounts', 'category.discounts'])
            ->whereIn('id', collect($items)->pluck('menu_id')->map(fn ($id) => (int) $id)->unique())
            ->get()->keyBy('id');

        $lines = [];
        $changes = [];

        foreach ($items as $index => $item) {
            $label = (string) ($item['name'] ?? 'Menu');
            $menu = $menus->get((int) $item['menu_id']);

            if ($menu === null) {
                $changes[] = ['type' => 'removed', 'message' => "{$label} sudah habis atau tidak tersedia, jadi dikeluarkan dari pesanan."];

                continue;
            }

            $selected = $this->selectOptions($menu, $item['options'] ?? []);

            if ($selected === null) {
                $changes[] = ['type' => 'removed', 'message' => "Pilihan varian {$menu->name} berubah, jadi dikeluarkan. Tambahkan lagi dari menu."];

                continue;
            }

            $extra = array_sum(array_column($selected, 'extra_price'));
            $extraWeight = array_sum(array_column($selected, 'extra_weight_grams'));
            $price = $this->pricing->calculate($menu, $extra);
            $quantity = (int) $item['quantity'];

            if (isset($item['expected_price']) && (int) $item['expected_price'] !== $price['total_price']) {
                $changes[] = ['type' => 'price_changed', 'message' => "Harga {$menu->name} sekarang ".Rupiah::format($price['total_price']).' (sebelumnya '.Rupiah::format((int) $item['expected_price']).').'];
            }

            $notes = trim((string) ($item['notes'] ?? ''));
            $lines[] = [
                'index' => $index,
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'slug' => $menu->slug,
                'photo_url' => $menu->photo_url,
                'menu_weight_grams' => $menu->weight_grams,
                'options' => $selected,
                'base_price' => $price['base_price'],
                'unit_price' => $price['unit_price'],
                'discount_id' => $price['discount_id'],
                'options_extra' => $extra,
                'unit_total' => $price['total_price'],
                'quantity' => $quantity,
                'notes' => $notes === '' ? null : $notes,
                'line_total' => $price['total_price'] * $quantity,
                'weight_grams' => ($menu->weight_grams + $extraWeight) * $quantity,
            ];
        }

        $subtotal = (int) array_sum(array_column($lines, 'line_total'));
        $gross = (int) array_sum(array_map(fn (array $line): int => ($line['base_price'] + $line['options_extra']) * $line['quantity'], $lines));
        $promo = $this->reviewPromo($promoCode, $subtotal, $phone);

        return [
            'lines' => $lines,
            'gross_subtotal' => $gross,
            'product_discount' => max(0, $gross - $subtotal),
            'subtotal' => $subtotal,
            'promo' => $promo,
            'total_estimate' => max(0, $subtotal - $promo['discount']),
            'total_weight_grams' => (int) array_sum(array_column($lines, 'weight_grams')),
            'changes' => $changes,
        ];
    }

    /**
     * Simpan pesanan. Idempotent per idempotency_key (BR-26).
     *
     * @param  array<string, mixed>  $data  data yang sudah divalidasi CheckoutRequest
     * @return array{0: Order, 1: bool} pesanan dan apakah baru dibuat
     *
     * @throws CheckoutNeedsApproval
     * @throws ValidationException
     */
    public function place(array $data): array
    {
        if ($existing = $this->existing($data['idempotency_key'])) {
            return [$existing, false];
        }

        $phone = PhoneNumber::normalize($data['customer_phone']);
        $review = $this->review($data['items'], $data['promo_code'] ?? null, $phone);
        $changes = $review['changes'];

        if ($review['promo']['code'] !== null && ! $review['promo']['valid']) {
            $changes[] = ['type' => 'promo_removed', 'message' => $review['promo']['reason'].' Kode promo dilepas.'];
        }

        if ($review['lines'] === []) {
            throw ValidationException::withMessages(['items' => 'Semua menu di keranjang sudah tidak tersedia.']);
        }

        if ($changes !== [] && ! ($data['accept_changes'] ?? false)) {
            throw new CheckoutNeedsApproval($review, $changes);
        }

        $address = $this->addressSnapshot($data['address']);
        $last = null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return [DB::transaction(fn (): Order => $this->create($data, $phone, $address, $review)), true];
            } catch (UniqueConstraintViolationException $exception) {
                if ($existing = $this->existing($data['idempotency_key'])) {
                    return [$existing, false];
                }

                $last = $exception; // tabrakan kode pesanan karena pesanan bersamaan: coba lagi
            }
        }

        throw $last;
    }

    private function existing(string $key): ?Order
    {
        return Order::query()->with('items')->where('idempotency_key', $key)->first();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $review
     */
    private function create(array $data, string $phone, array $address, array $review): Order
    {
        $order = Order::query()->create([
            'code' => OrderCode::next(),
            'customer_id' => null,
            'customer_name' => trim($data['customer_name']),
            'customer_phone' => $phone,
            'address_snapshot' => $address,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'subtotal' => $review['subtotal'],
            'promo_discount' => 0,
            'total_estimate' => $review['subtotal'],
            'total_weight_grams' => $review['total_weight_grams'],
            'source' => $data['source'] ?? null,
            'idempotency_key' => $data['idempotency_key'],
            'status' => OrderStatus::Ordered,
        ]);

        foreach ($review['lines'] as $line) {
            $order->items()->create([
                'menu_item_id' => $line['menu_id'],
                'name' => $line['name'],
                'base_price' => $line['base_price'],
                'unit_price' => $line['unit_price'],
                'discount_id' => $line['discount_id'],
                'options' => $line['options'] === [] ? null : $line['options'],
                'options_extra' => $line['options_extra'],
                'quantity' => $line['quantity'],
                'notes' => $line['notes'],
                'line_total' => $line['line_total'],
                'weight_grams' => $line['weight_grams'],
            ]);
        }

        if ($review['promo']['valid']) {
            $result = $this->promos->applyToOrder($review['promo']['code'], $order);

            if (! $result['valid']) {
                // Kondisi promo berubah di antara pratinjau dan penyimpanan: batalkan, minta persetujuan lagi.
                throw new CheckoutNeedsApproval($review, [['type' => 'promo_removed', 'message' => $result['reason'].' Kode promo dilepas.']]);
            }
        }

        return $order->refresh()->load('items');
    }

    /**
     * `pending` = nomor WhatsApp belum diisi: hanya aturan umum kode (minimal belanja, masa berlaku, kuota)
     * yang dicek; batas per nomor dicek lagi saat pesanan dibuat. `shortfall` = kurang belanja berapa untuk minimal belanja.
     *
     * @return array{code: ?string, valid: bool, discount: int, reason: ?string, pending: bool, shortfall: ?int}
     */
    private function reviewPromo(?string $promoCode, int $subtotal, ?string $phone): array
    {
        $code = strtoupper(trim((string) $promoCode));
        $promo = ['code' => $code === '' ? null : $code, 'valid' => false, 'discount' => 0, 'reason' => null, 'pending' => false, 'shortfall' => null];

        if ($code === '') {
            return $promo;
        }

        $normalized = PhoneNumber::normalize($phone);
        $result = $this->promos->validate($code, $subtotal, $normalized);

        return [...$promo, 'valid' => $result['valid'], 'discount' => $result['discount'], 'reason' => $result['reason'], 'pending' => $normalized === null, 'shortfall' => $result['shortfall'] ?? null];
    }

    /**
     * @param  list<array<string, mixed>>  $chosen
     * @return ?list<array{group_id: int, group_name: string, option_id: int, name: string, extra_price: int, extra_weight_grams: int}>
     */
    private function selectOptions(MenuItem $menu, array $chosen): ?array
    {
        $byGroup = collect($chosen)->groupBy(fn (array $option): int => (int) $option['group_id']);

        if ($byGroup->keys()->diff($menu->optionGroups->pluck('id'))->isNotEmpty()) {
            return null;
        }

        $selected = [];

        foreach ($menu->optionGroups as $group) {
            $picked = $byGroup->get($group->id, collect());

            if ($picked->count() > 1) {
                return null;
            }

            if ($picked->isEmpty()) {
                if ($group->is_required) {
                    return null;
                }

                continue;
            }

            $option = $group->options->firstWhere('id', (int) $picked->first()['option_id']);

            if ($option === null) {
                return null;
            }

            $selected[] = [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'option_id' => $option->id,
                'name' => $option->name,
                'extra_price' => $option->extra_price,
                'extra_weight_grams' => $option->extra_weight_grams,
            ];
        }

        return $selected;
    }

    /**
     * Snapshot alamat (BR-24). Nama wilayah diambil dari database, bukan dari browser.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function addressSnapshot(array $input): array
    {
        $province = Province::query()->find($input['province_code']);
        $regency = $province ? Regency::query()->where('province_code', $province->code)->find($input['regency_code']) : null;
        $district = $regency ? District::query()->where('regency_code', $regency->code)->find($input['district_code']) : null;
        $village = $district && filled($input['village_code'] ?? null)
            ? Village::query()->where('district_code', $district->code)->find($input['village_code'])
            : null;

        if ($district === null || (filled($input['village_code'] ?? null) && $village === null)) {
            throw ValidationException::withMessages(['address.province_code' => 'Provinsi, kota/kabupaten, kecamatan, dan kelurahan tidak cocok. Pilih ulang alamat.']);
        }

        $villageName = $village !== null && ! $village->isOther() ? $village->name : trim((string) ($input['manual_village_name'] ?? ''));

        if ($villageName === '') {
            throw ValidationException::withMessages(['address.manual_village_name' => 'Isi nama kelurahan/desa.']);
        }

        return array_filter([
            'street_address' => trim($input['street_address']),
            'village' => $villageName,
            'district' => $district->name,
            'regency' => $regency->name,
            'province' => $province->name,
            'postal_code' => $input['postal_code'] ?? $village?->postal_code,
            'landmark' => filled($input['landmark'] ?? null) ? trim($input['landmark']) : null,
            'latitude' => isset($input['latitude'], $input['longitude']) ? round((float) $input['latitude'], 6) : null,
            'longitude' => isset($input['latitude'], $input['longitude']) ? round((float) $input['longitude'], 6) : null,
        ], fn ($value) => $value !== null && $value !== '');
    }
}
