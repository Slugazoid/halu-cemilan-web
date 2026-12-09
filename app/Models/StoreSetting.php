<?php

namespace App\Models;

use App\Concerns\ClearsPublicCache;
use App\Support\Color;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Pengaturan toko. Selalu tepat satu baris; ambil lewat StoreSetting::current(). */
class StoreSetting extends Model
{
    use ClearsPublicCache;

    /** Baris tunggal pengaturan toko (dibuat oleh migration). */
    public const int SINGLETON_ID = 1;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'custom_labels' => 'array',
            'opening_hours' => 'array',
            'social_links' => 'array',
            'highlights' => 'array',
            'meta_templates' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'order_sequence' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /** Kunci hari untuk kolom opening_hours → label tampil. */
    public const array DAYS = [
        'senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis',
        'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu',
    ];

    /** Kunci kolom social_links → label tampil (FR-04). */
    public const array SOCIALS = [
        'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'shopee' => 'Shopee', 'tokopedia' => 'Tokopedia',
    ];

    /**
     * Jam buka per hari, hanya hari yang terisi: ['Senin' => '08.00–17.00', ...].
     * Data lama berbentuk satu teks dikembalikan sebagai ['Jam buka' => teks].
     *
     * @return array<string, string>
     */
    public function openingHoursByDay(): array
    {
        $hours = $this->opening_hours;

        if (! is_array($hours)) {
            return filled($hours) ? ['Jam buka' => $hours] : [];
        }

        $result = [];

        foreach (self::DAYS as $key => $label) {
            if (filled($hours[$key] ?? null)) {
                $result[$label] = $hours[$key];
            }
        }

        return $result;
    }

    /**
     * Tautan sosial media/marketplace yang terisi: ['Instagram' => 'https://...'].
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        $result = [];

        foreach (self::SOCIALS as $key => $label) {
            if (filled($this->social_links[$key] ?? null)) {
                $result[$label] = $this->social_links[$key];
            }
        }

        return $result;
    }

    /** Jam buka diringkas: "Senin–Minggu, 09.00–21.00" (hari berurutan berjam sama digabung). */
    public function openingHoursSummary(string $separator = ' · '): string
    {
        $groups = [];

        foreach ($this->openingHoursByDay() as $day => $time) {
            if (in_array(mb_strtolower((string) $time), ['', 'libur', 'tutup'], true)) {
                continue;
            }

            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['time'] === $time) {
                $groups[$last]['to'] = $day;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'time' => $time];
            }
        }

        return collect($groups)
            ->map(fn (array $g) => ($g['from'] === $g['to'] ? $g['from'] : $g['from'].'–'.$g['to']).', '.$g['time'])
            ->implode($separator);
    }

    /** Nomor WhatsApp untuk tampilan: 6281220004821 → 0812-2000-4821. */
    public function whatsappDisplay(): ?string
    {
        return $this->whatsapp_number
            ? preg_replace('/^62(\d{3})(\d{4})(\d+)$/', '0$1-$2-$3', $this->whatsapp_number)
            : null;
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null);
    }

    protected function faviconUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->favicon_path ? Storage::disk('public')->url($this->favicon_path) : null);
    }

    /** Gambar pratinjau tautan WA/IG (FR-72): gambar khusus, lalu foto sampul, lalu logo. */
    protected function ogImageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $path = $this->og_image_path ?: ($this->cover_path ?: $this->logo_path);

            return $path ? Storage::disk('public')->url($path) : null;
        });
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null);
    }

    protected function aboutPhotoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->about_photo_path ? Storage::disk('public')->url($this->about_photo_path) : null);
    }

    /** Baris pengaturan toko (di-cache; dibersihkan otomatis saat disimpan). Null bila belum di-seed. */
    public static function current(): ?self
    {
        return PublicCache::remember('store-settings', fn () => static::query()->first());
    }

    /** Teks tombol isian admin, atau nilai bawaan dari config/store.php. */
    public function buttonLabel(string $key): string
    {
        $custom = $this->custom_labels[$key] ?? null;

        return filled($custom) ? $custom : config("store.button_labels.{$key}.default");
    }

    /** Daftar font yang boleh dipilih admin → nama keluarga CSS + fallback. */
    public static function fontStack(string $font): string
    {
        $fallback = config('theme.fallback_stack');

        return "'{$font}', {$fallback}";
    }

    /** Font judul tetap dari design system (config/theme.php), bukan pilihan admin. */
    public static function headingFontStack(): string
    {
        return "'".config('theme.heading_font')."', ".config('theme.heading_fallback_stack');
    }

    /** CSS variables tema yang disuntikkan ke <head> layout. */
    public function themeCss(): string
    {
        $primary = Color::isHex($this->primary_color) ? $this->primary_color : config('theme.default_primary');
        $accent = Color::isHex($this->accent_color) ? $this->accent_color : config('theme.default_accent');
        $font = array_key_exists($this->font, config('theme.fonts')) ? $this->font : config('theme.default_font');

        return implode('', [
            ':root{',
            "--store-primary: {$primary};",
            '--store-on-primary: '.Color::textOn($primary).';',
            "--store-accent: {$accent};",
            '--store-on-accent: '.Color::textOn($accent).';',
            '--store-font: '.static::fontStack($font).';',
            '--store-heading-font: '.static::headingFontStack().';',
            '}',
        ]);
    }

    /** URL Google Fonts untuk font judul. */
    public function headingFontUrl(): ?string
    {
        return config('theme.heading_font_url');
    }

    /** URL Google Fonts untuk font terpilih (null bila font sistem). */
    public function fontUrl(): ?string
    {
        $font = array_key_exists($this->font, config('theme.fonts')) ? $this->font : config('theme.default_font');

        return config("theme.fonts.{$font}");
    }
}
