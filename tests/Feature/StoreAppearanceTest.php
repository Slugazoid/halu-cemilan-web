<?php

namespace Tests\Feature;

use App\Livewire\Admin\StoreSettings;
use App\Models\Admin;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StoreAppearanceTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(Admin::factory()->owner()->create(), 'admin');
        StoreSetting::query()->sole()->forceFill(['name' => 'Toko', 'is_published' => true])->save();
    }

    public function test_logo_and_favicon_are_uploaded_and_shown_on_the_website(): void
    {
        Livewire::test(StoreSettings::class, ['section' => 'tampilan'])
            ->set('logo', UploadedFile::fake()->image('logo.png'))
            ->set('favicon', UploadedFile::fake()->image('ikon.png', 64, 64))
            ->call('save')
            ->assertHasNoErrors();

        $store = StoreSetting::query()->sole();
        Storage::disk('public')->assertExists([$store->logo_path, $store->favicon_path]);

        $this->get(route('home'))->assertOk()
            ->assertSee('<img src="'.$store->logo_url.'"', false)
            ->assertSee('<link rel="icon" href="'.$store->favicon_url.'"', false)
            ->assertSee('<meta property="og:image" content="'.$store->logo_url.'">', false);
    }

    public function test_link_preview_prefers_cover_photo_over_logo(): void
    {
        StoreSetting::query()->sole()->update(['logo_path' => 'toko/logo.webp', 'cover_path' => 'toko/cover.webp']);

        $this->get(route('home'))->assertSee('og:image" content="'.Storage::disk('public')->url('toko/cover.webp'), false);
    }

    public function test_font_choice_is_saved_and_applied_immediately(): void
    {
        StoreSetting::current();

        Livewire::test(StoreSettings::class, ['section' => 'tampilan'])
            ->set('fields.font', 'DM Sans')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('DM Sans', StoreSetting::current()->font);
        $this->get(route('home'))->assertSee("--store-font: 'DM Sans'", false);
    }

    public function test_unknown_font_and_non_image_file_are_rejected(): void
    {
        Livewire::test(StoreSettings::class, ['section' => 'tampilan'])
            ->set('fields.font', 'Comic Sans')
            ->set('logo', UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['fields.font', 'logo']);
    }

    public function test_logo_can_be_removed(): void
    {
        Storage::disk('public')->put('toko/logo.webp', 'x');
        StoreSetting::query()->sole()->update(['logo_path' => 'toko/logo.webp']);

        Livewire::test(StoreSettings::class, ['section' => 'tampilan'])->call('removeImage', 'logo');

        $this->assertNull(StoreSetting::query()->sole()->logo_path);
        Storage::disk('public')->assertMissing('toko/logo.webp');
    }
}
