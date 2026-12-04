<?php

namespace App\Support;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\StoreSetting;
use Illuminate\Support\Str;

/**
 * Judul dan deskripsi halaman publik, dibuat otomatis dari data toko dan katalog.
 * Admin tidak mengisi SEO (hasil bimbingan 27 Nov). Tiap method mengembalikan
 * ['title' => ..., 'description' => ...] untuk dipakai di <head>.
 */
final class SeoMeta
{
    public const int TITLE_LIMIT = 70;

    public const int DESCRIPTION_LIMIT = 170;

    /** @return array{title: string, description: string} */
    public static function home(StoreSetting $store): array
    {
        $title = collect([$store->name, $store->city])->filter()->implode(' — ');

        return self::make(
            $title ?: 'Segera hadir',
            $store->tagline ?: ($store->name ? 'Informasi dan menu '.$store->name.self::inCity($store).'.' : 'Informasi dan menu toko.'),
        );
    }

    /** @return array{title: string, description: string} */
    public static function about(StoreSetting $store): array
    {
        return self::page(
            $store,
            'Tentang',
            $store->description ?: 'Cerita, lokasi, dan jam buka '.$store->name.self::inCity($store).'.',
        );
    }

    /** @return array{title: string, description: string} */
    public static function catalog(StoreSetting $store, ?Category $category = null): array
    {
        if ($category === null) {
            return self::page($store, 'Menu', 'Daftar menu dan harga '.$store->name.self::inCity($store).'. Pesan lewat WhatsApp.');
        }

        return self::page(
            $store,
            $category->name,
            $category->description ?: 'Pilihan '.$category->name.' dari '.$store->name.self::inCity($store).'. Pesan lewat WhatsApp.',
        );
    }

    /** @return array{title: string, description: string} */
    public static function item(StoreSetting $store, MenuItem $item): array
    {
        return self::page(
            $store,
            $item->name,
            $item->description ?: $item->name.' '.$item->weight_grams.' g, '.Rupiah::format($item->price)
                .', dari '.$store->name.self::inCity($store).'. Pesan lewat WhatsApp.',
        );
    }

    /**
     * Halaman biasa: "Nama halaman · Nama toko".
     *
     * @return array{title: string, description: string}
     */
    public static function page(StoreSetting $store, string $heading, ?string $description = null): array
    {
        $suffix = $store->name ? ' · '.$store->name : '';
        // Jika terlalu panjang, nama halaman yang dipotong supaya nama toko tetap terbaca.
        $room = max(20, self::TITLE_LIMIT - mb_strlen($suffix));

        return self::make(
            self::fit($heading, $room).$suffix,
            $description ?: $heading.' '.$store->name.'.',
        );
    }

    /** @return array{title: string, description: string} */
    private static function make(string $title, string $description): array
    {
        return [
            'title' => self::fit($title, self::TITLE_LIMIT),
            'description' => self::fit($description, self::DESCRIPTION_LIMIT),
        ];
    }

    /** Rapikan spasi/baris baru lalu potong di batas kata, total tidak melebihi $limit. */
    private static function fit(string $text, int $limit): string
    {
        $text = Str::squish($text);

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $space = mb_strrpos($cut, ' ');
        $cut = mb_substr($cut, 0, $space !== false && $space < $limit ? $space : $limit - 1);

        return rtrim($cut, ' .,;:-—·').'…';
    }

    private static function inCity(StoreSetting $store): string
    {
        return $store->city ? ' di '.$store->city : '';
    }
}
