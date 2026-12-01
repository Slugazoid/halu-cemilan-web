<?php

namespace Tests\Feature;

use App\Livewire\Admin\MenuCategories;
use App\Livewire\Admin\MenuDetail;
use App\Livewire\Admin\MenuForm;
use App\Livewire\Admin\MenuList;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Discount;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** A9: admin menu dipecah jadi halaman Kategori, Daftar, Form, dan Detail. */
class AdminMenuPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Category $snacks;

    private Category $drinks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->snacks = Category::query()->create(['name' => 'Camilan', 'slug' => 'camilan', 'sort_order' => 1]);
        $this->drinks = Category::query()->create(['name' => 'Minuman', 'slug' => 'minuman', 'sort_order' => 2]);
    }

    private function menu(Category $category, string $name, int $price, array $extra = []): MenuItem
    {
        return $category->menuItems()->create([
            'name' => $name, 'slug' => str($name)->slug()->value(), 'price' => $price, 'weight_grams' => 100,
            'sort_order' => MenuItem::query()->count() + 1, ...$extra,
        ]);
    }

    public function test_every_menu_page_opens_for_staff_and_marks_menu_in_the_sidebar(): void
    {
        $menu = $this->menu($this->snacks, 'Basreng Pedas', 12000);

        $this->get(route('admin.menu'))->assertOk()->assertSeeLivewire(MenuList::class)->assertSee('Basreng Pedas');
        $this->get(route('admin.menu.categories'))->assertOk()->assertSeeLivewire(MenuCategories::class)->assertSee('Camilan');
        $this->get(route('admin.menu.create'))->assertOk()->assertSeeLivewire(MenuForm::class)->assertSee('Tambah menu');
        $this->get(route('admin.menu.show', $menu))->assertOk()->assertSeeLivewire(MenuDetail::class)->assertSee('Rp 12.000');
        $this->get(route('admin.menu.edit', $menu))->assertOk()->assertSeeLivewire(MenuForm::class)->assertSee(['Ubah menu', 'Basreng Pedas']);

        $html = $this->get(route('admin.menu.show', $menu))->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('admin.menu'), '#').'"\s+aria-current="page"#', $html);
    }

    public function test_archived_or_unknown_menu_pages_are_404(): void
    {
        $menu = $this->menu($this->snacks, 'Basreng Pedas', 12000);
        $menu->delete();

        $this->get(route('admin.menu.show', $menu))->assertNotFound();
        $this->get(route('admin.menu.edit', $menu))->assertNotFound();
        $this->get('/admin/menu/99999')->assertNotFound();
        $this->get('/admin/menu/bukan-angka')->assertNotFound();
    }

    public function test_list_searches_filters_and_sorts(): void
    {
        $this->menu($this->snacks, 'Basreng Pedas', 15000);
        $this->menu($this->snacks, 'Makaroni Balado', 8000, ['is_available' => false]);
        $this->menu($this->drinks, 'Es Teh', 5000, ['is_visible' => false, 'is_featured' => true]);

        Livewire::test(MenuList::class)
            ->assertSeeInOrder(['Basreng Pedas', 'Makaroni Balado', 'Es Teh'])
            ->set('search', 'balado')
            ->assertSee('Makaroni Balado')->assertDontSee('Basreng Pedas')->assertSee('1 dari 3 menu cocok')
            ->set('search', '')
            ->set('categoryFilter', (string) $this->drinks->id)
            ->assertSee('Es Teh')->assertDontSee('Basreng Pedas')
            ->set('categoryFilter', '')
            ->set('statusFilter', 'habis')
            ->assertSee('Makaroni Balado')->assertDontSee('Es Teh')
            ->set('statusFilter', 'tersembunyi')
            ->assertSee('Es Teh')->assertDontSee('Makaroni Balado')
            ->set('statusFilter', 'unggulan')
            ->assertSee('Es Teh')->assertDontSee('Basreng Pedas')
            ->call('clearFilters')
            ->set('sort', 'termurah')
            ->assertSeeInOrder(['Es Teh', 'Makaroni Balado', 'Basreng Pedas'])
            ->set('sort', 'termahal')
            ->assertSeeInOrder(['Basreng Pedas', 'Makaroni Balado', 'Es Teh'])
            ->set('sort', 'terbaru')
            ->assertSeeInOrder(['Es Teh', 'Makaroni Balado', 'Basreng Pedas'])
            ->set('sort', 'nama')
            ->assertSeeInOrder(['Basreng Pedas', 'Es Teh', 'Makaroni Balado']);
    }

    public function test_filters_live_in_the_address_bar_and_bad_values_are_ignored(): void
    {
        $this->menu($this->snacks, 'Basreng Pedas', 15000);
        $this->menu($this->drinks, 'Es Teh', 5000);

        $this->get(route('admin.menu', ['kategori' => $this->drinks->id]))->assertSee('Es Teh')->assertDontSee('Basreng Pedas');
        $this->get(route('admin.menu', ['cari' => 'basreng', 'urut' => 'termahal']))->assertSee('Basreng Pedas')->assertDontSee('Es Teh');
        $this->get(route('admin.menu', ['kategori' => '1 OR 1=1', 'status' => 'aneh', 'urut' => 'drop']))->assertOk()
            ->assertSee('Basreng Pedas')->assertSee('Es Teh');
        $this->get(route('admin.menu', ['cari' => '%']))->assertOk()->assertSee('Tidak ada menu yang cocok');
    }

    public function test_visibility_and_availability_toggle_from_the_list(): void
    {
        $menu = $this->menu($this->snacks, 'Basreng Pedas', 12000);

        Livewire::test(MenuList::class)
            ->call('toggleVisibility', $menu->id)
            ->assertSee('Tersembunyi')
            ->call('toggleAvailability', $menu->id)
            ->assertSee('Habis')
            ->assertHasNoErrors();

        $menu->refresh();
        $this->assertFalse($menu->is_visible);
        $this->assertFalse($menu->is_available);
    }

    public function test_archiving_the_last_menu_on_a_page_goes_back_a_page(): void
    {
        foreach (range(1, MenuList::PER_PAGE + 1) as $n) {
            $last = $this->menu($this->snacks, 'Menu '.$n, 10000);
        }

        Livewire::test(MenuList::class)
            ->call('gotoPage', 2)
            ->assertSee('Menu 13')
            ->call('archiveItem', $last->id)
            ->assertSee('Menu 12');

        $this->assertSoftDeleted($last);
    }

    public function test_saving_the_form_goes_to_the_detail_page(): void
    {
        Livewire::test(MenuForm::class)
            ->set('item.category_id', $this->snacks->id)
            ->set('item.name', '  Basreng Pedas  ')
            ->set('item.price', 12000)
            ->set('item.weight_grams', 100)
            ->set('item.description', '  Renyah.  ')
            ->call('saveItem')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.menu.show', MenuItem::query()->sole()));

        $menu = MenuItem::query()->sole();
        $this->assertSame('Basreng Pedas', $menu->name);
        $this->assertSame('Renyah.', $menu->description);

        Livewire::test(MenuForm::class, ['menuItemId' => $menu->id])
            ->assertSet('item.description', 'Renyah.')
            ->assertSet('item.ingredients', '')
            ->set('item.price', 13000)
            ->call('saveItem')
            ->assertRedirect(route('admin.menu.show', $menu));

        $this->assertSame(13000, $menu->refresh()->price);
    }

    public function test_create_form_can_preselect_a_category_from_the_address(): void
    {
        $this->get(route('admin.menu.create', ['kategori' => $this->drinks->id]))->assertOk();

        Livewire::test(MenuForm::class, ['categoryId' => $this->drinks->id])->assertSet('item.category_id', $this->drinks->id);
        Livewire::test(MenuForm::class, ['categoryId' => 99999])->assertSet('item.category_id', '');
    }

    public function test_form_explains_when_there_is_no_category_yet(): void
    {
        Category::query()->delete();

        Livewire::test(MenuForm::class)->assertSee('Belum ada kategori')->assertSee(route('admin.menu.categories'));
        Livewire::test(MenuList::class)->assertSee('Buat kategori');
    }

    public function test_detail_page_shows_all_menu_data_and_the_active_discount(): void
    {
        $menu = $this->menu($this->snacks, 'Basreng Pedas', 20000, [
            'description' => 'Renyah dan pedas.', 'ingredients' => 'Ikan, tepung', 'shelf_life' => '3 bulan', 'labels' => ['Pedas'],
        ]);
        $group = $menu->optionGroups()->create(['name' => 'Level pedas', 'is_required' => true, 'sort_order' => 0]);
        $group->options()->create(['name' => 'Level 5', 'extra_price' => 1000, 'extra_weight_grams' => 0, 'sort_order' => 0]);
        $discount = Discount::query()->create(['name' => 'Promo Gajian', 'type' => 'percent', 'value' => 10, 'starts_at' => now()->subDay(), 'is_active' => true]);
        $discount->menuItems()->attach($menu);

        Livewire::test(MenuDetail::class, ['menuItemId' => $menu->id])
            ->assertSee(['Basreng Pedas', 'Camilan', 'Renyah dan pedas.', 'Ikan, tepung', '3 bulan', 'Pedas'])
            ->assertSee(['Level pedas', 'wajib dipilih', 'Level 5', '+ Rp 1.000'])
            ->assertSee(['Rp 18.000', 'Rp 20.000', 'Promo Gajian'])
            ->assertSee('/menu/basreng-pedas');
    }

    public function test_archiving_from_the_detail_page_returns_to_the_list(): void
    {
        $menu = $this->menu($this->snacks, 'Basreng Pedas', 12000);

        Livewire::test(MenuDetail::class, ['menuItemId' => $menu->id])
            ->call('archiveItem', $menu->id)
            ->assertRedirect(route('admin.menu'));

        $this->assertSoftDeleted($menu);
    }

    public function test_category_page_counts_menus_and_blocks_archiving_a_used_category(): void
    {
        $this->menu($this->snacks, 'Basreng Pedas', 12000);
        $this->menu($this->snacks, 'Makaroni', 8000);

        Livewire::test(MenuCategories::class)
            ->assertSee('2 menu')
            ->call('archiveCategory', $this->snacks->id)
            ->assertHasErrors('archive')
            ->call('archiveCategory', $this->drinks->id)
            ->assertHasNoErrors();

        $this->assertNotSoftDeleted($this->snacks);
        $this->assertSoftDeleted($this->drinks);
    }

    public function test_category_can_be_edited_and_cancelled(): void
    {
        Livewire::test(MenuCategories::class)
            ->call('editCategory', $this->snacks->id)
            ->assertSet('category.name', 'Camilan')
            ->assertSee('Ubah kategori')
            ->set('category.name', 'Camilan Pedas')
            ->set('category.description', 'Semua yang pedas')
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('editingCategory', null);

        $this->assertSame('Camilan Pedas', $this->snacks->refresh()->name);
        $this->assertSame('camilan', $this->snacks->slug);

        Livewire::test(MenuCategories::class)
            ->call('editCategory', $this->snacks->id)
            ->call('cancelCategory')
            ->assertSet('category.name', '')
            ->assertSet('editingCategory', null);
    }

    public function test_must_change_password_admin_cannot_use_menu_components(): void
    {
        $this->actingAs(Admin::factory()->create(['must_change_password' => true]), 'admin');

        Livewire::test(MenuList::class)->assertForbidden();
        Livewire::test(MenuCategories::class)->assertForbidden();
        Livewire::test(MenuForm::class)->assertForbidden();
    }
}
