<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\StoreSetting;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Konten profil placeholder: FAQ, testimoni, keunggulan, jam buka, sosial media, foto contoh. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedProfile();
        $this->seedPhotos();

        foreach (MockData::get('faqs') as $i => [$question, $answer]) {
            Faq::query()->firstOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'sort_order' => $i + 1],
            );
        }

        foreach (MockData::get('testimonials') as $i => [$name, $quote]) {
            Testimonial::query()->firstOrCreate(
                ['name' => $name],
                ['quote' => $quote, 'sort_order' => $i + 1],
            );
        }
    }

    /** Hanya mengisi yang masih kosong, jadi aman dijalankan ulang tanpa menimpa isian admin. */
    private function seedProfile(): void
    {
        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
        $weekdays = array_fill_keys(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'], '08.00–17.00');

        $store->highlights ??= ['Renyah dan gurih', 'Level pedas bisa dipilih', 'Dikirim ke seluruh Indonesia'];
        $store->social_links ??= ['instagram' => 'https://www.instagram.com/halucemilaninstan'];
        $store->shipping_couriers ??= 'JNE, J&T, SiCepat';

        if (! is_array($store->opening_hours)) {
            $store->opening_hours = $weekdays + ['minggu' => 'Libur'];
        }

        $store->save();
    }

    /** Gambar polos sebagai pengganti foto asli; dilewati saat tes. */
    private function seedPhotos(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
        $store->cover_path ??= $this->placeholder('toko/contoh-sampul.webp', 1600, 700, [161, 38, 32]);
        $store->about_photo_path ??= $this->placeholder('toko/contoh-tentang.webp', 900, 700, [242, 169, 0]);
        $store->save();

        if (GalleryImage::query()->doesntExist()) {
            foreach ([[161, 38, 32], [242, 169, 0], [120, 80, 50]] as $i => $color) {
                GalleryImage::query()->create([
                    'path' => $this->placeholder('galeri/contoh-'.($i + 1).'.webp', 800, 800, $color),
                    'alt' => 'Foto contoh '.($i + 1),
                    'sort_order' => $i + 1,
                ]);
            }
        }
    }

    /** @param  array{int, int, int}  $rgb */
    private function placeholder(string $path, int $width, int $height, array $rgb): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, ...$rgb));

        ob_start();
        imagewebp($image);
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }
}
