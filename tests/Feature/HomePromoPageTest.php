<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Support\VoucherPresenter;
use Database\Seeders\HaluCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Beranda dan halaman Promo sesuai desain Figma. */
class HomePromoPageTest extends TestCase
{
    use RefreshDatabase;

    private function seedFigmaStore(): void
    {
        $this->seed();
        $this->seed(HaluCatalogSeeder::class);
        StoreSetting::query()->sole()->forceFill(['is_published' => true])->save();
    }

    public function test_home_hero_has_three_slides_without_a_pause_button(): void
    {
        $this->seedFigmaStore();

        $this->get('/')->assertOk()
            ->assertSee('Satu paket,', false)->assertSee('banyak rasa!')
            ->assertSee('Sekilo basreng,', false)->assertSee('dua rasa!')
            ->assertSee('Lihat Paket Bundling')->assertSee('Pilih Varian')->assertSee('Tanya Admin')
            ->assertSee('halu/img/bundle-wide.webp', false)->assertSee('halu/img/basreng.webp', false)
            ->assertSee('data-hero-dot="2"', false)
            ->assertDontSee('Jeda', false)->assertDontSee('data-hero-toggle', false);
    }

    public function test_floating_whatsapp_button_uses_the_store_number(): void
    {
        $this->seedFigmaStore();
        $number = StoreSetting::query()->sole()->whatsapp_number;

        $this->get('/')->assertOk()
            ->assertSee('class="wa-float"', false)
            ->assertSee('https://wa.me/'.$number.'?text=', false)
            ->assertSee('Chat WA');

        StoreSetting::query()->sole()->forceFill(['whatsapp_number' => null])->save();

        $this->get('/')->assertOk()->assertDontSee('class="wa-float"', false);
    }

    public function test_home_has_every_figma_section(): void
    {
        $this->seedFigmaStore();

        $this->get('/')->assertOk()
            ->assertSee('Ngemil dulu,')->assertSee('baru lanjut!')
            ->assertSee('Jelajahi Cemilan')->assertSee('Lihat Paket Hemat')
            ->assertSee('Cemilan Rumahan')->assertSee('Cerita Lengkap Halu')
            ->assertSee('cemilan terjual di Tokopedia')
            ->assertSee('Explore Our Snacks')->assertSee('Makaroni Pedas Bumbu Cikruh')
            ->assertSee('Lihat Semua Produk')
            ->assertSee('Halu ada di mana-mana!')->assertSee('Belanja langsung')
            ->assertSee('Ada yang mau ditanya?')->assertSee('Chat sekarang')
            ->assertSee('Lokasi')->assertSee('Petunjuk arah')->assertSee('Tanya lewat WA')
            ->assertSee('Yuk, cari')->assertSee('Bagaimana cara membeli cemilan Halu?')
            ->assertSee('Jangan cuma dihaluin,')->assertSee('Pesan di Website')
            ->assertSee('id="lokasi"', false)->assertSee('id="kontak"', false)->assertSee('id="faq"', false);
    }

    public function test_home_shows_exactly_four_snacks_with_discount_price(): void
    {
        $this->seedFigmaStore();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'data-product'));
        $this->assertStringContainsString('Rp34.799', $html);
    }

    public function test_home_category_pills_link_to_category_pages(): void
    {
        $this->seedFigmaStore();

        $this->get('/')->assertOk()
            ->assertSee(route('store.category', 'basreng'), false)
            ->assertSee(route('store.catalog'), false);
    }

    public function test_home_marketplace_links_come_from_store_settings_and_hide_when_missing(): void
    {
        $this->seedFigmaStore();
        $this->get('/')->assertOk()->assertSee('https://shopee.co.id/halucemilaninstan', false)->assertSee('@halucemilaninstan');

        StoreSetting::query()->sole()->update(['social_links' => ['instagram' => 'https://www.instagram.com/halu/']]);

        $this->get('/')->assertOk()
            ->assertDontSee('https://shopee.co.id/halucemilaninstan', false)
            ->assertSee('Tautan menyusul')->assertSee('@halu');
    }

    public function test_unpublished_home_still_shows_coming_soon(): void
    {
        $this->seedFigmaStore();
        StoreSetting::query()->sole()->update(['is_published' => false]);

        $this->get('/')->assertOk()->assertSee('Segera hadir')->assertDontSee('Explore Our Snacks');
    }

    public function test_promo_page_lists_discounted_menu_compare_box_and_vouchers(): void
    {
        $this->seedFigmaStore();

        $this->get('/promo')->assertOk()
            ->assertSee('Harga')->assertSee('spesial')->assertSee('Cuma di website Halu')
            ->assertSee('Promo berakhir dalam')
            ->assertSee('Diskon cemilan')->assertSee('3 produk')
            ->assertSee('Basreng Campur')->assertSee('Sosis Goreng')->assertSee('Paket Hemat 6-in-1')
            ->assertDontSee('Makaroni Cikruh 450 g')
            ->assertSee('Contoh beda harga')->assertSee('Rp40.999')->assertSee('Rp34.799')->assertSee('Hemat Rp6.200')
            ->assertSee('HALU10')->assertSee('Diskon 10% (maks. Rp15.000), min. belanja Rp50.000')
            ->assertSee('NGEMIL5K')->assertSee('Rp5rb')->assertSee('Potongan Rp5.000, min. belanja Rp30.000')
            ->assertSee('Syarat: berlaku untuk pesanan lewat website ini saja');
    }

    public function test_promo_countdown_follows_the_earliest_ending_discount(): void
    {
        $this->seedFigmaStore();
        $this->travelTo(now()->startOfDay()->addHours(10));
        Discount::query()->update(['ends_at' => now()->addDays(2)->addHours(3)->addMinutes(4)->addSeconds(5)]);

        $this->get('/promo')->assertOk()
            ->assertSee('data-countdown="'.now()->addDays(2)->addHours(3)->addMinutes(4)->addSeconds(5)->toIso8601String().'"', false)
            ->assertSeeInOrder(['data-cd="d">02<', 'data-cd="h">03<', 'data-cd="m">04<', 'data-cd="s">05<'], false);
    }

    public function test_promo_page_hides_vouchers_that_are_expired_or_out_of_quota(): void
    {
        $this->seedFigmaStore();
        PromoCode::query()->where('code', 'HALU10')->update(['ends_at' => now()->subMinute()]);
        PromoCode::query()->where('code', 'NGEMIL5K')->update(['quota' => 3, 'used_count' => 3]);

        $this->get('/promo')->assertOk()->assertDontSee('HALU10')->assertDontSee('NGEMIL5K')->assertDontSee('Syarat: berlaku');
    }

    public function test_promo_page_without_any_promo_shows_empty_state(): void
    {
        $this->seedFigmaStore();
        Discount::query()->update(['is_active' => false]);
        PromoCode::query()->update(['is_active' => false]);

        $this->get('/promo')->assertOk()
            ->assertSee('Belum ada promo saat ini.')
            ->assertDontSee('Promo berakhir dalam')->assertDontSee('Contoh beda harga');
    }

    public function test_promo_page_is_hidden_while_store_is_unpublished(): void
    {
        $this->seedFigmaStore();
        StoreSetting::query()->sole()->update(['is_published' => false]);

        $this->get('/promo')->assertNotFound();
    }

    public function test_voucher_presenter_formats_amounts(): void
    {
        $this->seedFigmaStore();
        $percent = PromoCode::query()->where('code', 'HALU10')->sole();
        $fixed = new PromoCode(['code' => 'BESAR', 'type' => 'fixed', 'value' => 1_500_000, 'min_spend' => 0, 'new_customers_only' => true]);

        $this->assertSame('10%', VoucherPresenter::make($percent)['amount']);
        $this->assertSame('diskon', VoucherPresenter::make($percent)['unit']);
        $this->assertSame('Rp1,5jt', VoucherPresenter::make($fixed)['amount']);
        $this->assertSame('Potongan Rp1.500.000', VoucherPresenter::make($fixed)['description']);
        $this->assertSame('Untuk pelanggan baru', VoucherPresenter::make($fixed)['note']);
    }
}
