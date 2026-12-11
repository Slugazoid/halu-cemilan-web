<?php

namespace App\Support;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\URL;

/** Pesan WhatsApp pesanan sesuai docs/05-kontrak-checkout.md (BR-31: kurang dari 2.000 karakter). */
final class OrderWhatsAppMessage
{
    private const int LIMIT = 1900;

    /** @return array{text: string, url: string} */
    public static function for(Order $order, StoreSetting $store): array
    {
        $text = self::build($order, $store, compact: false);

        if (mb_strlen($text) > self::LIMIT) {
            $text = self::build($order, $store, compact: true);
        }

        return ['text' => $text, 'url' => 'https://wa.me/'.$store->whatsapp_number.'?text='.rawurlencode($text)];
    }

    private static function build(Order $order, StoreSetting $store, bool $compact): string
    {
        $address = $order->address_snapshot ?? [];
        $fullAddress = collect([
            $address['street_address'] ?? null,
            isset($address['village']) ? 'Kel. '.$address['village'] : null,
            isset($address['district']) ? 'Kec. '.$address['district'] : null,
            $address['regency'] ?? null,
            trim(($address['province'] ?? '').' '.($address['postal_code'] ?? '')),
        ])->filter()->implode(', ');

        $lines = [
            'Halo '.($store->name ?: 'kami').', saya mau pesan:',
            '',
            'Kode pesanan: '.$order->code,
            'Nama: '.$order->customer_name,
            'No HP: '.$order->customer_phone,
            'Alamat: '.$fullAddress,
        ];

        if (filled($address['landmark'] ?? null)) {
            $lines[] = 'Patokan: '.$address['landmark'];
        }

        if (isset($address['latitude'], $address['longitude'])) {
            $lines[] = 'Titik peta: https://maps.google.com/?q='.$address['latitude'].','.$address['longitude'];
        }

        $lines[] = 'Total berat: '.number_format($order->total_weight_grams, 0, ',', '.').' g';
        $lines[] = '';
        $lines[] = 'Pesanan:';

        foreach ($order->items->values() as $index => $item) {
            $options = collect($item->options ?? [])->pluck('name')->implode(', ');
            $unitWeight = intdiv($item->weight_grams, max(1, $item->quantity));
            $lines[] = ($index + 1).'. '.$item->name.' '.$unitWeight.' g x'.$item->quantity
                .($options !== '' && ! $compact ? " ({$options})" : '').' - '.Rupiah::format($item->line_total);

            if (filled($item->notes) && ! $compact) {
                $lines[] = '   Catatan: '.$item->notes;
            }
        }

        $lines[] = '';
        $lines[] = 'Subtotal: '.Rupiah::format($order->subtotal);

        if ($order->promo_discount > 0) {
            $lines[] = 'Kode promo '.$order->promo_code.': -'.Rupiah::format($order->promo_discount);
        }

        $lines[] = 'Total estimasi: '.Rupiah::format($order->total_estimate);
        $lines[] = '(Ongkir ekspedisi & total akhir dikonfirmasi penjual)';
        $lines[] = '';
        $lines[] = 'Catatan: '.(filled($order->notes) ? $order->notes : '-');

        if ($compact) {
            $lines[] = '';
            $lines[] = 'Detail lengkap: '.URL::signedRoute('store.sent', ['order' => $order->code]);
        }

        return implode("\n", $lines);
    }
}
