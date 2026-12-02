<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\LocksStore;
use App\Models\Category;
use App\Services\RedirectService;
use App\Support\SlugGenerator;
use App\Support\SortOrder;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Halaman master data kategori menu: daftar, tambah, ubah, arsipkan, seret urutan. */
class MenuCategories extends Component
{
    use LocksStore;

    private const array FIELDS = ['name', 'slug', 'description', 'meta_title', 'meta_description'];

    public array $category = ['name' => '', 'slug' => '', 'description' => '', 'meta_title' => '', 'meta_description' => ''];

    #[Locked]
    public ?int $editingCategory = null;

    public function editCategory(int $id): void
    {
        $this->resetValidation();
        $this->editingCategory = $id;
        $this->category = array_map(
            fn ($value) => $value ?? '',
            Category::query()->findOrFail($id)->only(self::FIELDS),
        );
    }

    public function saveCategory(): void
    {
        $data = $this->validate([
            'category' => ['required', 'array:'.implode(',', self::FIELDS)],
            'category.name' => ['required', 'string', 'max:60'],
            'category.slug' => ['nullable', 'string', 'max:60'],
            'category.meta_title' => ['nullable', 'string', 'max:70'],
            'category.meta_description' => ['nullable', 'string', 'max:170'],
            'category.description' => ['nullable', 'string', 'max:5000'],
        ])['category'];

        foreach (['description', 'meta_title', 'meta_description'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        $data['name'] = trim($data['name']);
        $redirects = app(RedirectService::class);

        $this->withStoreLock(function () use ($data, $redirects): void {
            $slug = trim((string) ($data['slug'] ?? ''));
            unset($data['slug']);

            if ($this->editingCategory === null) {
                $data['slug'] = SlugGenerator::unique(Category::class, $slug !== '' ? $slug : $data['name']);
                $data['sort_order'] = SortOrder::next(Category::class);
                Category::query()->create($data);

                return;
            }

            $category = Category::query()->findOrFail($this->editingCategory);
            $oldSlug = $category->slug;

            if ($slug !== '' && $slug !== $oldSlug) {
                $data['slug'] = SlugGenerator::unique(Category::class, $slug, $category->id);
            }

            $category->update($data);

            if ($category->slug !== $oldSlug) {
                $redirects->record('/menu/kategori/'.$oldSlug, '/menu/kategori/'.$category->slug);
            }
        });

        $this->cancelCategory();
        session()->flash('status', 'Kategori disimpan.');
    }

    public function cancelCategory(): void
    {
        $this->reset('category', 'editingCategory');
        $this->resetValidation();
    }

    public function archiveCategory(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $category = Category::query()->findOrFail($id);

            if ($category->menuItems()->exists()) {
                throw ValidationException::withMessages(['archive' => 'Kategori "'.$category->name.'" masih berisi menu. Pindahkan atau arsipkan menunya dulu.']);
            }

            $category->delete();
        });

        if ($this->editingCategory === $id) {
            $this->cancelCategory();
        }

        session()->flash('status', 'Kategori diarsipkan.');
    }

    /** Seret kategori ke urutan baru (FR-44). `$position` = indeks baru, mulai dari 0. */
    public function sortCategory(int|string $id, int $position): void
    {
        $this->withStoreLock(fn () => SortOrder::move(
            Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            (int) $id,
            $position,
        ));
    }

    public function render(): View
    {
        return view('livewire.admin.menu-categories', [
            'categories' => Category::query()->withCount('menuItems')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
