<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi checkout tanpa akun (docs/05-kontrak-checkout.md). Harga dari browser hanya dipakai untuk mendeteksi perubahan. */
class CheckoutRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public static function itemRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.name' => ['nullable', 'string', 'max:80'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notes' => ['nullable', 'string', 'max:100'],
            'items.*.expected_price' => ['nullable', 'integer', 'min:0'],
            'items.*.options' => ['nullable', 'array', 'max:10'],
            'items.*.options.*.group_id' => ['required', 'integer'],
            'items.*.options.*.option_id' => ['required', 'integer'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...self::itemRules(),
            'customer_name' => ['required', 'string', 'max:50'],
            'customer_phone' => ['required', 'string', 'max:20', fn (string $attribute, mixed $value, \Closure $fail) => PhoneNumber::isValid($value) ?: $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890.')],
            'address' => ['required', 'array'],
            'address.province_code' => ['required', 'string', 'size:2'],
            'address.regency_code' => ['required', 'string', 'size:4'],
            'address.district_code' => ['required', 'string', 'size:6'],
            'address.village_code' => ['nullable', 'string', 'max:10'],
            'address.manual_village_name' => ['nullable', 'string', 'max:50'],
            'address.postal_code' => ['nullable', 'digits:5'],
            'address.street_address' => ['required', 'string', 'max:150'],
            'address.landmark' => ['nullable', 'string', 'max:100'],
            // Titik dari peta (opsional); batas kasar wilayah Indonesia.
            'address.latitude' => ['nullable', 'numeric', 'between:-11.5,6.5', 'required_with:address.longitude'],
            'address.longitude' => ['nullable', 'numeric', 'between:94,142', 'required_with:address.latitude'],
            'notes' => ['nullable', 'string', 'max:200'],
            'promo_code' => ['nullable', 'string', 'max:20'],
            'idempotency_key' => ['required', 'uuid'],
            'source' => ['nullable', 'string', 'max:20'],
            'accept_changes' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'customer_name' => 'nama',
            'customer_phone' => 'nomor WhatsApp',
            'address.province_code' => 'provinsi',
            'address.regency_code' => 'kota/kabupaten',
            'address.district_code' => 'kecamatan',
            'address.village_code' => 'kelurahan/desa',
            'address.manual_village_name' => 'nama kelurahan/desa',
            'address.postal_code' => 'kode pos',
            'address.street_address' => 'alamat lengkap',
            'address.landmark' => 'patokan',
            'address.latitude' => 'titik peta',
            'address.longitude' => 'titik peta',
            'notes' => 'catatan',
            'promo_code' => 'kode promo',
            'items' => 'keranjang',
        ];
    }

    protected function prepareForValidation(): void
    {
        $source = strtolower((string) $this->input('source'));
        $source = preg_replace('/[^a-z0-9_-]/', '', $source);

        $this->merge(['source' => $source === '' ? null : substr($source, 0, 20)]);
    }
}
