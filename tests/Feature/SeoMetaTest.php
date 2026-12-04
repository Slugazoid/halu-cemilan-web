<?php

namespace Tests\Feature;

use App\Livewire\Admin\MenuCategories;
use App\Livewire\Admin\MenuForm;
use App\Models\Admin;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\StoreSetting;
use App\Support\SeoMeta;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Judul & deskripsi halaman publik dibuat otomatis; admin tidak mengisi SEO (hasil bimbingan 27 Nov). */
class SeoMetaTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Category $category;

    private MenuItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID)->update([
            'name' => 'Halu Cemilan', 'city' => 'Bandung', 'tagline' => 'Pedasnya bikin halu',
            'description' => 'Cerita usaha kami.', 'privacy_policy' => 'Isi kebijakan.', 'is_published' => true,
            // Nilai lama di kolom meta tidak boleh dipakai lagi.
            'meta_title' => 'Judul lama', 'meta_description' => 'Deskripsi lama',
        ]);
        $this->category = Category::query()->create([
            'name' => 'Basreng', 'slug' => 'basreng', 'meta_title' => 'Judul lama', 'meta_description' => 'Deskripsi lama',
        ]);
        $this->item = MenuItem::query()->create([
            'category_id' => $this->category->id, 'name' => 'Basreng Pedas', 'slug' => 'basreng-pedas',
            'price' => 12000, 'weight_grams' => 100, 'meta_title' => 'Judul lama', 'meta_description' => 'Deskripsi lama',
        ]);
    }

    private function assertMeta(string $url, string $title, string $description): void
    {
        $this->get($url)->assertOk()
            ->assertSee('<title>'.e($title).'</title>', false)
            ->assertSee('<meta name="description" content="'.e($description).'">', false)
            ->assertSee('<meta property="og:title" content="'.e($title).'">', false)
            ->assertSee('<meta property="og:description" content="'.e($description).'">', false)
            ->assertDontSee('Judul lama')
            ->assertDontSee('Deskripsi lama');
    }

    public function test_every_public_page_uses_the_automatic_template(): void
    {
        $this->assertMeta(route('home'), 'Halu Cemilan — Bandung', 'Pedasnya bikin halu');
        $this->assertMeta(route('store.about'), 'Tentang · Halu Cemilan', 'Cerita usaha kami.');
        $this->assertMeta(route('store.catalog'), 'Menu · Halu Cemilan', 'Daftar menu dan harga Halu Cemilan di Bandung. Pesan lewat WhatsApp.');
        $this->assertMeta(route('store.category', 'basreng'), 'Basreng · Halu Cemilan', 'Pilihan Basreng dari Halu Cemilan di Bandung. Pesan lewat WhatsApp.');
        $this->assertMeta(route('store.item', 'basreng-pedas'), 'Basreng Pedas · Halu Cemilan', 'Basreng Pedas 100 g, Rp 12.000, dari Halu Cemilan di Bandung. Pesan lewat WhatsApp.');
        $this->assertMeta(route('store.privacy'), 'Kebijakan Privasi · Halu Cemilan', 'Kebijakan Privasi Halu Cemilan.');
    }

    public function test_written_descriptions_are_used_and_escaped(): void
    {
        $this->category->update(['description' => 'Basreng "renyah" & gurih']);
        $this->item->update(['description' => "Renyah.\n\nPedas <banget>."]);

        $this->assertMeta(route('store.category', 'basreng'), 'Basreng · Halu Cemilan', 'Basreng "renyah" & gurih');
        $this->assertMeta(route('store.item', 'basreng-pedas'), 'Basreng Pedas · Halu Cemilan', 'Renyah. Pedas <banget>.');
    }

    public function test_long_text_is_cut_at_the_limits_and_keeps_the_store_name(): void
    {
        $this->item->forceFill(['name' => str_repeat('Basreng Pedas ', 6), 'description' => str_repeat('renyah ', 60)]);

        $meta = SeoMeta::item(StoreSetting::query()->firstOrFail(), $this->item);

        $this->assertLessThanOrEqual(SeoMeta::TITLE_LIMIT, mb_strlen($meta['title']));
        $this->assertStringEndsWith('… · Halu Cemilan', $meta['title']);
        $this->assertLessThanOrEqual(SeoMeta::DESCRIPTION_LIMIT, mb_strlen($meta['description']));
        $this->assertStringEndsWith('renyah…', $meta['description']);
    }

    public function test_home_template_copes_with_missing_store_data(): void
    {
        $store = new StoreSetting(['name' => 'Halu Cemilan']);

        $this->assertSame(['title' => 'Halu Cemilan', 'description' => 'Informasi dan menu Halu Cemilan.'], SeoMeta::home($store));
        $this->assertSame(['title' => 'Segera hadir', 'description' => 'Informasi dan menu toko.'], SeoMeta::home(new StoreSetting));
    }

    public function test_admin_has_no_seo_inputs_or_page(): void
    {
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');

        $this->get('/admin/seo')->assertNotFound();
        $this->get(route('admin.menu'))->assertDontSee('SEO');
        Livewire::test(MenuForm::class, ['menuItemId' => $this->item->id])->assertDontSee('SEO')->call('saveItem')->assertHasNoErrors();
        Livewire::test(MenuCategories::class)->call('editCategory', $this->category->id)->assertDontSee('SEO')->call('saveCategory')->assertHasNoErrors();
        $this->get(route('admin.menu.show', $this->item->id))->assertOk()->assertDontSee('SEO');
    }
}
