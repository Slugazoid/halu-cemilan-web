<?php

namespace Tests\Feature;

use App\Jobs\ConvertImageToWebp;
use App\Livewire\Admin\StoreContent;
use App\Livewire\Admin\StoreProfile;
use App\Models\Admin;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\StoreSetting;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StoreProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
        $this->actingAs(Admin::factory()->owner()->create(['must_change_password' => false]), 'admin');
    }

    public function test_owner_can_open_the_profile_page_and_staff_cannot(): void
    {
        $this->get(route('admin.profil'))->assertOk()->assertSee('Hero beranda')->assertSee('FAQ');

        $this->actingAs(Admin::factory()->create(['must_change_password' => false]), 'admin');
        $this->get(route('admin.profil'))->assertForbidden();
    }

    public function test_profile_is_saved_and_shown_on_the_about_page(): void
    {
        Livewire::test(StoreProfile::class)
            ->set('fields.name', 'Halu')
            ->set('highlights', "Renyah\n\n  Pedas  ")
            ->set('hours.senin', '08.00–17.00')
            ->set('socials.instagram', 'https://www.instagram.com/halu')
            ->set('fields.shipping_couriers', 'JNE')
            ->call('save')
            ->assertHasNoErrors();

        $store = StoreSetting::query()->sole();
        $this->assertSame(['Renyah', 'Pedas'], $store->highlights);
        $this->assertSame(['Senin' => '08.00–17.00'], $store->openingHoursByDay());
        $this->assertSame(['Instagram' => 'https://www.instagram.com/halu'], $store->socialLinks());

        $store->update(['is_published' => true]);
        $this->get(route('store.about'))->assertOk()->assertSee('Senin')->assertSee('Ekspedisi: JNE');
    }

    public function test_social_links_must_be_https_urls(): void
    {
        Livewire::test(StoreProfile::class)
            ->set('fields.name', 'Halu')
            ->set('socials.tiktok', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('socials.tiktok');
    }

    public function test_cover_photo_is_queued_for_conversion(): void
    {
        Livewire::test(StoreProfile::class)
            ->set('fields.name', 'Halu')
            ->set('cover', UploadedFile::fake()->image('sampul.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        Queue::assertPushed(ConvertImageToWebp::class, fn ($job) => $job->column === 'cover_path');
    }

    public function test_gallery_accepts_at_most_twelve_photos(): void
    {
        foreach (range(1, GalleryImage::MAX_IMAGES) as $i) {
            GalleryImage::query()->create(['path' => "galeri/{$i}.webp", 'alt' => "Foto {$i}", 'sort_order' => $i]);
        }

        Livewire::test(StoreContent::class)
            ->set('galleryPhoto', UploadedFile::fake()->image('baru.jpg'))
            ->set('galleryAlt', 'Foto baru')
            ->call('addImage')
            ->assertHasErrors('galleryPhoto');

        $this->assertSame(GalleryImage::MAX_IMAGES, GalleryImage::query()->count());
    }

    public function test_gallery_photo_can_be_added_and_deleted(): void
    {
        $component = Livewire::test(StoreContent::class)
            ->set('galleryPhoto', UploadedFile::fake()->image('baru.jpg'))
            ->set('galleryAlt', 'Basreng')
            ->call('addImage')
            ->assertHasNoErrors();

        Queue::assertPushed(ConvertImageToWebp::class);
        $component->call('deleteImage', GalleryImage::query()->sole()->id);
        $this->assertSame(0, GalleryImage::query()->count());
    }

    public function test_testimonials_and_faqs_can_be_added_edited_sorted_and_deleted(): void
    {
        $component = Livewire::test(StoreContent::class)
            ->set('testimonial.name', 'Sari')->set('testimonial.quote', 'Enak')->call('saveTestimonial')
            ->set('faq.question', 'Satu?')->set('faq.answer', 'Ya')->call('saveFaq')
            ->set('faq.question', 'Dua?')->set('faq.answer', 'Ya')->call('saveFaq')
            ->assertHasNoErrors();

        [$first, $second] = Faq::query()->orderBy('sort_order')->get()->all();
        $component->call('sortFaq', $second->id, 0)
            ->call('editFaq', $first->id)->set('faq.is_visible', false)->call('saveFaq')
            ->call('deleteTestimonial', Testimonial::query()->sole()->id);

        $this->assertSame(['Dua?', 'Satu?'], Faq::query()->orderBy('sort_order')->pluck('question')->all());
        $this->assertSame(['Dua?'], Faq::query()->visible()->pluck('question')->all());
        $this->assertSame(0, Testimonial::query()->count());
    }
}
