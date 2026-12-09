<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Discount;
use App\Models\Faq;
use App\Models\MenuItem;
use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Support\SlugGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Katalog contoh sesuai desain Figma dosen (11 produk, diskon web, kode promo).
 * Sumber: mock/halu-katalog.json. Aman dijalankan ulang.
 *
 * Menu placeholder lama dari CatalogSeeder yang belum pernah dipesan dihapus,
 * supaya katalog tidak bercampur dua versi.
 */
class HaluCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(base_path('mock/halu-katalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $names = array_column($data['menu'], 'name');

        // Menu lama yang belum pernah dipesan dihapus; yang sudah punya pesanan
        // disembunyikan supaya riwayat pesanan tetap utuh.
        MenuItem::query()->whereNotIn('name', $names)->get()
            ->each(function (MenuItem $menu): void {
                if ($menu->orderItems()->doesntExist()) {
                    $menu->delete();
                } else {
                    $menu->update(['is_visible' => false]);
                }
            });

        $categories = [];

        foreach ($data['categories'] as $i => $name) {
            $categories[$name] = Category::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => SlugGenerator::unique(Category::class, $name), 'sort_order' => $i + 1],
            );
            $categories[$name]->update(['sort_order' => $i + 1]);
        }

        Category::query()->whereNotIn('name', $data['categories'])->get()
            ->each(function (Category $category): void {
                if ($category->menuItems()->doesntExist()) {
                    $category->delete();
                }
            });

        $promoEnd = $data['promo_end'];

        foreach ($data['menu'] as $i => $row) {
            $photo = null;

            if ($row['image']) {
                $photo = 'menu/halu/'.$row['image'].'.webp';
                Storage::disk('public')->put($photo, file_get_contents(public_path('halu/img/'.$row['image'].'.webp')));
            }

            $menu = MenuItem::query()->where('name', $row['name'])->first();
            $attributes = [
                'category_id' => $categories[$row['cat']]->id,
                'description' => $row['desc'],
                'price' => $row['price'],
                'weight_grams' => $row['weight'],
                'photo_path' => $photo,
                'photo_alt' => 'Ilustrasi '.$row['name'],
                'labels' => [],
                'is_available' => true,
                'is_visible' => true,
                'is_featured' => $i < 4,
                'sort_order' => $i + 1,
            ];

            if ($menu) {
                $menu->update($attributes);
                $menu->optionGroups()->each(fn ($group) => $group->delete());
            } else {
                $menu = MenuItem::query()->create($attributes + [
                    'name' => $row['name'],
                    'slug' => SlugGenerator::unique(MenuItem::class, $row['name']),
                ]);
            }

            foreach ($row['options'] as $g => $group) {
                $optionGroup = $menu->optionGroups()->create([
                    'name' => $group['group'],
                    'is_required' => $group['required'],
                    'sort_order' => $g + 1,
                ]);

                foreach ($group['items'] as $o => [$name, $extraPrice, $extraWeight]) {
                    $optionGroup->options()->create([
                        'name' => $name,
                        'extra_price' => $extraPrice,
                        'extra_weight_grams' => $extraWeight,
                        'sort_order' => $o + 1,
                    ]);
                }
            }

            $menu->discounts()->detach();

            if ($row['promo_pct']) {
                $discount = Discount::query()->updateOrCreate(
                    ['name' => 'Promo khusus web '.$row['promo_pct'].'%'],
                    [
                        'type' => 'percent',
                        'value' => $row['promo_pct'],
                        'starts_at' => now()->subDay(),
                        'ends_at' => $promoEnd,
                        'is_active' => true,
                    ],
                );
                $menu->discounts()->attach($discount->id);
            }
        }

        // Footer dan info toko sesuai desain (nomor WhatsApp sengaja tidak diubah).
        StoreSetting::query()->find(StoreSetting::SINGLETON_ID)?->update([
            'social_links' => $data['social_links'],
            'opening_hours' => array_fill_keys(array_keys(StoreSetting::DAYS), $data['opening_hours']),
        ]);

        // FAQ Beranda sesuai desain; FAQ contoh lama dari ContentSeeder disembunyikan.
        foreach ($data['faqs'] as $i => [$question, $answer]) {
            Faq::query()->updateOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'sort_order' => $i + 1, 'is_visible' => true],
            );
        }

        Faq::query()->whereIn('question', array_column(MockData::get('faqs'), 0))
            ->whereNotIn('question', array_column($data['faqs'], 0))
            ->update(['is_visible' => false]);

        foreach ($data['promo_codes'] as $code) {
            PromoCode::query()->updateOrCreate(['code' => $code['code']], $code + [
                'starts_at' => now()->subDay(),
                'ends_at' => $promoEnd,
                'is_active' => true,
            ]);
        }
    }
}
