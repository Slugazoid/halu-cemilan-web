<?php

namespace Tests\Feature;

use App\Enums\DiscountStatus;
use App\Jobs\ConvertImageToWebp;
use App\Livewire\Admin\Banners;
use App\Models\Admin;
use App\Models\Banner;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\PromoCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminBannersTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function banner(array $attributes = []): Banner
    {
        return Banner::query()->create(array_merge(['title' => 'Promo akhir pekan', 'alt_text' => 'Paket camilan hemat',
            'image_path' => 'banners/contoh.webp', 'link_type' => 'none', 'sort_order' => 1, 'is_active' => true], $attributes));
    }

    private function form()
    {
        return Livewire::test(Banners::class, ['showForm' => true])->set('form.title', 'Promo akhir pekan')
            ->set('form.alt_text', 'Paket camilan hemat')->set('photo', UploadedFile::fake()->image('banner.jpg', 1200, 600));
    }

    private function menu(): MenuItem
    {
        $category = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan']);

        return $category->menuItems()->create(['name' => 'Basreng', 'slug' => 'basreng', 'price' => 10000, 'weight_grams' => 100, 'is_visible' => true]);
    }

    public static function roles(): array
    {
        return ['staf' => ['staff'], 'pemilik' => ['owner']];
    }

    #[DataProvider('roles')]
    public function test_staff_and_owner_can_open_pages_and_manage_banners(string $role): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs($role === 'owner' ? Admin::factory()->owner()->create() : Admin::factory()->create(), 'admin');
        $this->get(route('admin.banner'))->assertOk()->assertSeeLivewire(Banners::class);
        $this->get(route('admin.banners.create'))->assertOk()->assertSee('Teks alt');

        $this->form()->call('save')->assertHasNoErrors()->assertRedirect(route('admin.banner'));

        $banner = Banner::query()->sole();
        $this->assertSame('Promo akhir pekan', $banner->title);
        $this->assertNull($banner->starts_at);
        $this->assertNull($banner->ends_at);
        $this->assertNull($banner->target_id);
        $this->assertStringEndsWith('.webp', $banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($banner->image_path));
        $this->assertSame(2, intdiv($width, $height));
        $this->get(route('admin.banners.edit', $banner))->assertOk();
        Livewire::test(Banners::class, ['showForm' => true, 'bannerId' => $banner->id])
            ->set('form.title', 'Judul baru')->call('save')->assertHasNoErrors();
        $this->assertSame('Judul baru', $banner->refresh()->title);
        $list = Livewire::test(Banners::class)->call('showDetail', $banner->id)->assertSee('Paket camilan hemat')
            ->call('closeDetail')->assertSet('detailId', null)->call('toggleActive', $banner->id)->assertHasNoErrors();
        $this->assertFalse($banner->refresh()->is_active);
        $list->call('confirmDelete', $banner->id)->assertSee('Hapus banner Judul baru?')->call('cancelDelete');
        $this->assertModelExists($banner);
        $list->call('confirmDelete', $banner->id)->call('delete')->assertHasNoErrors();
        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing($banner->image_path);
    }

    public function test_guests_inactive_admins_and_temporary_password_accounts_cannot_use_banner_actions(): void
    {
        $this->get(route('admin.banner'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.banners.create'))->assertRedirectToRoute('admin.login');
        Livewire::test(Banners::class)->assertForbidden();
        $this->actingAs(Admin::factory()->create(['is_active' => false]), 'admin');
        Livewire::test(Banners::class)->assertForbidden();
        $this->actingAs(Admin::factory()->create(['must_change_password' => true]), 'admin');
        Livewire::test(Banners::class)->assertForbidden();
        $this->assertDatabaseCount('banners', 0);
    }

    public static function invalidImages(): array
    {
        return ['square' => ['square.jpg', 600, 600, 100, 'dimensions'],
            'too large' => ['large.png', 1200, 600, 2049, 'max'],
            'gif' => ['animation.gif', 1200, 600, 100, 'mimes']];
    }

    #[DataProvider('invalidImages')]
    public function test_banner_image_rules_reject_invalid_upload_without_creating_record(string $name, int $width, int $height, int $size, string $rule): void
    {
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->form()->set('photo', UploadedFile::fake()->image($name, $width, $height)->size($size))
            ->call('save')->assertHasErrors(['photo' => $rule]);

        $this->assertDatabaseCount('banners', 0);
        Queue::assertNothingPushed();
    }

    public function test_text_alt_title_image_and_valid_period_are_required_as_applicable(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $form = Livewire::test(Banners::class, ['showForm' => true]);
        $form->call('save')->assertHasErrors(['form.title', 'form.alt_text', 'photo']);
        $this->assertDatabaseCount('banners', 0);
        $form->set('form.title', str_repeat('x', 81))->set('form.alt_text', str_repeat('x', 126))
            ->set('form.starts_at', '2026-12-06T12:00')->set('form.ends_at', '2026-12-06T12:00')
            ->call('save')->assertHasErrors(['form.title' => 'max', 'form.alt_text' => 'max', 'form.ends_at' => 'after']);
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_upload_is_queued_with_existing_image_service(): void
    {
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->form()->call('save')->assertHasNoErrors();

        $banner = Banner::query()->sole();
        $this->assertSame('', $banner->image_path);
        Queue::assertPushed(ConvertImageToWebp::class, fn ($job) => $job->modelClass === Banner::class && $job->modelId === $banner->id
            && $job->directory === 'banners' && $job->column === 'image_path');
        $this->assertSame([], Banner::query()->displayableAt(now())->pluck('id')->all());
    }

    public function test_replacing_image_keeps_banner_and_removes_previous_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(Admin::factory()->create(), 'admin');
        $banner = $this->banner();
        Storage::disk('public')->put($banner->image_path, 'old image');
        $old = $banner->image_path;

        Livewire::test(Banners::class, ['showForm' => true, 'bannerId' => $banner->id])
            ->set('photo', UploadedFile::fake()->image('new.webp', 1200, 600))->call('save')->assertHasNoErrors();

        $this->assertDatabaseCount('banners', 1);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($banner->refresh()->image_path);
    }

    public function test_five_active_limit_is_enforced_for_create_and_switch_but_existing_banner_can_be_edited(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(Admin::factory()->create(), 'admin');
        foreach (range(1, 5) as $i) {
            $this->banner(['title' => 'Aktif '.$i, 'starts_at' => now()->addDays($i)]);
        }
        $existing = Banner::query()->first();
        $inactive = $this->banner(['is_active' => false]);

        $form = $this->form()->call('save')->assertHasErrors('activeLimit')->assertSee('Maksimal 5 banner aktif');
        $form->assertSet('form.title', 'Promo akhir pekan')->call('closeActiveLimit')->assertHasNoErrors('activeLimit')
            ->assertDontSee('banner-active-limit-title');
        Livewire::test(Banners::class)->call('toggleActive', $inactive->id)->assertHasErrors('activeLimit')
            ->assertSee('Maksimal 5 banner aktif')->call('closeActiveLimit')->assertHasNoErrors('activeLimit');

        $this->assertSame(5, Banner::query()->where('is_active', true)->count());
        $this->assertFalse($inactive->refresh()->is_active);
        Livewire::test(Banners::class, ['showForm' => true, 'bannerId' => $existing->id])->set('form.title', 'Diperbarui')->call('save')->assertHasNoErrors();
        $this->assertSame('Diperbarui', $existing->refresh()->title);
        Livewire::test(Banners::class)->call('toggleActive', $existing->id)->call('toggleActive', $inactive->id)->assertHasNoErrors();
        $this->assertTrue($inactive->refresh()->is_active);
        $form->set('form.is_active', false)->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('banners', 7);
        Queue::assertPushed(ConvertImageToWebp::class, 1);
    }

    public function test_all_five_link_types_are_saved_with_correct_target_and_irrelevant_target_is_cleared(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $menu = $this->menu();
        $promo = PromoCode::query()->create(['code' => 'PROMO10', 'type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subDay()]);
        foreach (['none' => null, 'menu' => $menu->id, 'category' => $menu->category_id, 'promo_page' => null, 'promo_code' => $promo->id] as $type => $target) {
            $this->form()->set('form.link_type', $type)->set('form.target_id', $target ?? 99999)->call('save')->assertHasNoErrors();
            $banner = Banner::query()->latest('id')->first();
            $this->assertSame($type, $banner->link_type->value);
            $this->assertSame($target, $banner->target_id);
        }
        $this->assertDatabaseCount('banners', 5);
        Queue::assertPushed(ConvertImageToWebp::class, 5);
    }

    public function test_missing_hidden_and_archived_targets_are_rejected(): void
    {
        Storage::fake('local');
        Queue::fake();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $menu = $this->menu();
        $form = $this->form()->set('form.link_type', 'menu')->set('form.target_id', 99999);
        $form->call('save')->assertHasErrors('form.target_id');
        $menu->update(['is_visible' => false]);
        $form->set('form.target_id', $menu->id)->call('save')->assertHasErrors('form.target_id');
        $menu->delete();
        $form->call('save')->assertHasErrors('form.target_id');
        $form->set('form.link_type', 'category')->set('form.target_id', $menu->category_id)->call('save')->assertHasErrors('form.target_id');
        $this->assertDatabaseCount('banners', 0);
        Queue::assertNothingPushed();
    }

    public function test_searching_target_keeps_selected_option_and_changing_type_clears_selection(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $menu = $this->menu();
        Livewire::test(Banners::class, ['showForm' => true])->set('form.link_type', 'menu')
            ->set('form.target_id', $menu->id)->set('targetSearch', 'Tidak cocok')
            ->assertViewHas('targetOptions', fn ($options) => $options->pluck('id')->all() === [$menu->id])
            ->set('form.link_type', 'none')->assertSet('form.target_id', '')->assertSet('targetSearch', '');
    }

    public function test_period_status_and_public_query_use_exclusive_end_and_hide_unavailable_targets(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $plain = $this->banner();
        $future = $this->banner(['starts_at' => now()->addHour()]);
        $expired = $this->banner(['ends_at' => now()]);
        $off = $this->banner(['is_active' => false]);
        $this->assertSame(DiscountStatus::Active, $plain->status());
        $this->assertSame(DiscountStatus::Scheduled, $future->status());
        $this->assertSame(DiscountStatus::Expired, $expired->status());
        $this->assertSame(DiscountStatus::Inactive, $off->status());
        $menu = $this->menu();
        $menuBanner = $this->banner(['link_type' => 'menu', 'target_id' => $menu->id]);
        $categoryBanner = $this->banner(['link_type' => 'category', 'target_id' => $menu->category_id]);
        $promo = PromoCode::query()->create(['code' => 'PROMO10', 'type' => 'fixed', 'value' => 1000, 'starts_at' => now()->subDay()]);
        $promoBanner = $this->banner(['link_type' => 'promo_code', 'target_id' => $promo->id]);
        $this->banner(['image_path' => '']);
        $this->assertSame([$plain->id, $menuBanner->id, $categoryBanner->id, $promoBanner->id], Banner::query()->displayableAt(now())->orderBy('id')->pluck('id')->all());

        $menu->update(['is_visible' => false]);
        $promo->update(['ends_at' => now()]);

        $this->assertSame([$plain->id], Banner::query()->displayableAt(now())->pluck('id')->all());
        $menu->update(['is_visible' => true]);
        $menu->category->delete();
        $this->assertSame([$plain->id], Banner::query()->displayableAt(now())->pluck('id')->all());
    }

    public function test_sorting_moves_banner_on_current_page_without_disrupting_other_pages(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');
        $rows = collect(range(1, 12))->map(fn ($i) => $this->banner(['title' => 'Banner '.$i, 'sort_order' => $i, 'is_active' => false]));
        $list = Livewire::test(Banners::class)->set('pageSize', '10')->call('applyPageSize')->call('nextPage');

        $list->call('sortBanner', $rows->last()->id, 0)->assertHasNoErrors();

        $expected = array_merge($rows->take(10)->pluck('id')->all(), [$rows->last()->id, $rows->get(10)->id]);
        $this->assertSame($expected, Banner::query()->orderBy('sort_order')->pluck('id')->all());
        $list->set('search', 'Banner')->call('sortBanner', $rows->last()->id, 0)->assertHasErrors('sorting');
        $this->assertSame($expected, Banner::query()->orderBy('sort_order')->pluck('id')->all());
    }

    public function test_search_status_page_sizes_and_jump_use_filtered_results(): void
    {
        $this->freezeTime();
        $this->actingAs(Admin::factory()->create(), 'admin');
        foreach (range(1, 25) as $i) {
            $this->banner(['title' => 'Banner '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'sort_order' => $i, 'is_active' => false]);
        }
        $list = Livewire::test(Banners::class)->assertViewHas('banners', fn ($p) => $p->count() === 20)
            ->set('jumpPage', '2')->call('jumpToPage')->assertHasNoErrors()
            ->assertViewHas('banners', fn ($p) => $p->count() === 5 && $p->currentPage() === 2)
            ->set('search', 'Banner 01')->assertViewHas('banners', fn ($p) => $p->total() === 1 && $p->currentPage() === 1)
            ->set('jumpPage', '2')->call('jumpToPage')->assertHasErrors('jumpPage')
            ->set('search', '')->set('statusFilter', 'active')->call('applyFilters')->assertViewHas('banners', fn ($p) => $p->total() === 0)
            ->set('statusFilter', 'inactive')->call('applyFilters')->set('pageSize', '50')->call('applyPageSize')
            ->assertViewHas('banners', fn ($p) => $p->count() === 25)
            ->set('pageSize', '500')->call('applyPageSize')->assertHasErrors('pageSize');
    }
}
