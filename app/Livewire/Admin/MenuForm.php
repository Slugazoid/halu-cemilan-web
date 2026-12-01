<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\LocksStore;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\MenuOptionGroup;
use App\Services\ImageService;
use App\Services\RedirectService;
use App\Support\PublicCache;
use App\Support\SlugGenerator;
use App\Support\SortOrder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Halaman Form Tambah/Ubah Menu: data dasar, foto, label, varian, status. */
class MenuForm extends Component
{
    use LocksStore, WithFileUploads;

    private const array ITEM_DEFAULTS = [
        'category_id' => '', 'name' => '', 'slug' => '', 'description' => '', 'price' => '', 'weight_grams' => '',
        'photo_alt' => '', 'meta_title' => '', 'meta_description' => '', 'labels' => [], 'ingredients' => '', 'shelf_life' => '',
        'is_visible' => true, 'is_available' => true, 'is_featured' => false,
    ];

    private const int MAX_GROUPS = 10;

    private const int MAX_OPTIONS = 20;

    public array $item = self::ITEM_DEFAULTS;

    /**
     * Grup varian menu (FR-13). Tiap grup: id, name, is_required,
     * options[] dengan id, name, extra_price, extra_weight_grams. Urutan array = urutan tampil.
     */
    public array $groups = [];

    /** Foto baru yang dipilih (belum disimpan). */
    public $photo = null;

    #[Locked]
    public ?int $menuItemId = null;

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'groups.*.options.required' => 'Setiap grup varian minimal punya satu opsi.',
            'groups.*.options.min' => 'Setiap grup varian minimal punya satu opsi.',
        ];
    }

    public function mount(?int $menuItemId = null, ?int $categoryId = null): void
    {
        if ($menuItemId === null) {
            if ($categoryId !== null && Category::query()->whereKey($categoryId)->exists()) {
                $this->item['category_id'] = $categoryId;
            }

            return;
        }

        $menu = MenuItem::query()->with('optionGroups.options')->findOrFail($menuItemId);
        $this->menuItemId = $menu->id;
        $this->item = array_map(fn ($value) => $value ?? '', $menu->only(array_keys(self::ITEM_DEFAULTS)));
        $this->item['labels'] = array_values($menu->labels ?? []);
        $this->groups = $menu->optionGroups->map(fn (MenuOptionGroup $group): array => [
            'id' => $group->id,
            'name' => $group->name,
            'is_required' => $group->is_required,
            'options' => $group->options->map(fn (MenuOption $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'extra_price' => $option->extra_price,
                'extra_weight_grams' => $option->extra_weight_grams,
            ])->all(),
        ])->all();
    }

    public function saveItem(): void
    {
        $validated = $this->validate([
            'item' => ['required', 'array:'.implode(',', array_keys(self::ITEM_DEFAULTS))],
            'item.name' => ['required', 'string', 'max:80'],
            'item.slug' => ['nullable', 'string', 'max:60'],
            'item.photo_alt' => ['nullable', 'string', 'max:125'],
            'item.meta_title' => ['nullable', 'string', 'max:70'],
            'item.meta_description' => ['nullable', 'string', 'max:170'],
            'item.labels' => ['nullable', 'array'],
            'item.labels.*' => ['string', Rule::in(MenuItem::LABELS)],
            'photo' => ['nullable', ...ImageService::rules()],
            'groups' => ['array', 'max:'.self::MAX_GROUPS],
            'groups.*.id' => ['nullable', 'integer'],
            'groups.*.name' => ['required', 'string', 'max:50'],
            'groups.*.is_required' => ['boolean'],
            'groups.*.options' => ['required', 'array', 'min:1', 'max:'.self::MAX_OPTIONS],
            'groups.*.options.*.id' => ['nullable', 'integer'],
            'groups.*.options.*.name' => ['required', 'string', 'max:50'],
            'groups.*.options.*.extra_price' => ['required', 'integer', 'between:0,4294967295'],
            'groups.*.options.*.extra_weight_grams' => ['required', 'integer', 'between:0,65535'],
            'item.category_id' => ['required', 'integer', Rule::exists('categories', 'id')->withoutTrashed()],
            'item.price' => ['required', 'integer', 'between:1,4294967295'],
            'item.weight_grams' => ['required', 'integer', 'between:1,65535'],
            'item.description' => ['nullable', 'string', 'max:5000'],
            'item.ingredients' => ['nullable', 'string', 'max:2000'],
            'item.shelf_life' => ['nullable', 'string', 'max:50'],
            'item.is_visible' => ['required', 'boolean'],
            'item.is_available' => ['required', 'boolean'],
            'item.is_featured' => ['required', 'boolean'],
        ]);
        $data = $validated['item'];
        $groups = $validated['groups'] ?? [];
        $data['name'] = trim($data['name']);

        foreach (['photo_alt', 'meta_title', 'meta_description', 'description', 'ingredients', 'shelf_life'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        // Label disimpan berurutan sesuai daftar resmi; tanpa label = null.
        $data['labels'] = array_values(array_intersect(MenuItem::LABELS, $data['labels'] ?? [])) ?: null;

        $redirects = app(RedirectService::class);

        $item = $this->withStoreLock(function () use ($data, $groups, $redirects): MenuItem {
            Category::query()->findOrFail($data['category_id']);
            $item = $this->menuItemId === null ? new MenuItem : MenuItem::query()->findOrFail($this->menuItemId);

            if ($data['is_featured'] && ! $item->is_featured && MenuItem::query()->where('is_featured', true)->count() >= MenuItem::MAX_FEATURED) {
                throw ValidationException::withMessages(['item.is_featured' => 'Maksimal delapan menu unggulan. Lepas salah satu dulu di Daftar Menu.']);
            }

            // Slug: kosong = otomatis dari nama; diubah = simpan alamat lama sebagai redirect 301 (BR-49, BR-50).
            $oldSlug = $item->exists ? $item->slug : null;
            $slug = trim((string) ($data['slug'] ?? ''));
            unset($data['slug']);

            if (! $item->exists) {
                $item->slug = SlugGenerator::unique(MenuItem::class, $slug !== '' ? $slug : $data['name']);
                $item->sort_order = SortOrder::next(MenuItem::class);
            } elseif ($slug !== '' && $slug !== $oldSlug) {
                $item->slug = SlugGenerator::unique(MenuItem::class, $slug, $item->id);
            }

            $item->fill($data)->save();
            $this->syncOptionGroups($item, $groups);

            if ($oldSlug !== null && $item->slug !== $oldSlug) {
                $redirects->record('/menu/'.$oldSlug, '/menu/'.$item->slug);
            }

            return $item;
        });

        PublicCache::flush();

        // Foto dikonversi ke WebP di belakang layar (queue); kolom photo_path terisi setelah job selesai.
        $hasNewPhoto = $this->photo !== null;

        if ($hasNewPhoto) {
            app(ImageService::class)->queue($item, 'photo_path', $this->photo, $item->slug, 'menu');
        }

        session()->flash('status', $hasNewPhoto ? 'Menu disimpan. Foto sedang diproses.' : 'Menu disimpan.');
        $this->redirectRoute('admin.menu.show', ['menuItem' => $item->id], navigate: false);
    }

    public function addGroup(): void
    {
        if (count($this->groups) < self::MAX_GROUPS) {
            $this->groups[] = ['id' => null, 'name' => '', 'is_required' => false, 'options' => [$this->blankOption()]];
        }
    }

    public function removeGroup(int $group): void
    {
        unset($this->groups[$group]);
        $this->groups = array_values($this->groups);
    }

    public function addOption(int $group): void
    {
        if (isset($this->groups[$group]) && count($this->groups[$group]['options']) < self::MAX_OPTIONS) {
            $this->groups[$group]['options'][] = $this->blankOption();
        }
    }

    public function removeOption(int $group, int $option): void
    {
        if (isset($this->groups[$group]['options'][$option])) {
            unset($this->groups[$group]['options'][$option]);
            $this->groups[$group]['options'] = array_values($this->groups[$group]['options']);
        }
    }

    public function removePhoto(): void
    {
        abort_if($this->menuItemId === null, 404);

        $this->withStoreLock(function (): void {
            $item = MenuItem::query()->findOrFail($this->menuItemId);

            if ($item->photo_path) {
                Storage::disk('public')->delete($item->photo_path);
                $item->forceFill(['photo_path' => null])->save();
            }
        });

        $this->reset('photo');
        session()->flash('status', 'Foto dihapus.');
    }

    public function render(): View
    {
        $menu = $this->menuItemId ? MenuItem::query()->find($this->menuItemId) : null;

        return view('livewire.admin.menu-form', [
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'currentPhoto' => $menu?->photo_url,
            'currentSlug' => $menu?->slug,
            'featuredCount' => MenuItem::query()->where('is_featured', true)->count(),
            'maxFeatured' => MenuItem::MAX_FEATURED,
        ]);
    }

    private function blankOption(): array
    {
        return ['id' => null, 'name' => '', 'extra_price' => 0, 'extra_weight_grams' => 0];
    }

    /**
     * Samakan grup & opsi di database dengan form. ID yang sudah ada dipertahankan
     * (keranjang pelanggan menyimpan option_ids); yang hilang dari form dihapus.
     * ID yang bukan milik menu ini diabaikan dan diperlakukan sebagai baru.
     *
     * @param  list<array<string, mixed>>  $groups
     */
    private function syncOptionGroups(MenuItem $item, array $groups): void
    {
        $existing = $item->optionGroups()->with('options')->get()->keyBy('id');
        $keptGroups = [];

        foreach (array_values($groups) as $position => $row) {
            $group = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            $group ??= new MenuOptionGroup(['menu_item_id' => $item->id]);
            $group->fill([
                'name' => trim($row['name']),
                'is_required' => (bool) ($row['is_required'] ?? false),
                'sort_order' => $position,
            ])->save();
            $keptGroups[] = $group->id;

            $existingOptions = $group->wasRecentlyCreated ? collect() : $group->options->keyBy('id');
            $keptOptions = [];

            foreach (array_values($row['options']) as $optionPosition => $optionRow) {
                $option = isset($optionRow['id']) ? $existingOptions->get((int) $optionRow['id']) : null;
                $option ??= new MenuOption(['menu_option_group_id' => $group->id]);
                $option->fill([
                    'name' => trim($optionRow['name']),
                    'extra_price' => (int) $optionRow['extra_price'],
                    'extra_weight_grams' => (int) $optionRow['extra_weight_grams'],
                    'sort_order' => $optionPosition,
                ])->save();
                $keptOptions[] = $option->id;
            }

            $existingOptions->except($keptOptions)->each->delete();
        }

        $existing->except($keptGroups)->each(function (MenuOptionGroup $group): void {
            $group->options()->delete();
            $group->delete();
        });
    }
}
