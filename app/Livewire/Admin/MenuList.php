<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ManagesMenuItems;
use App\Models\Category;
use App\Models\MenuItem;
use App\Support\SortOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Halaman Daftar Menu: cari, filter kategori/status, urutkan, aksi cepat, seret urutan. */
class MenuList extends Component
{
    use ManagesMenuItems, WithPagination;

    public const int PER_PAGE = 12;

    /** Pilihan status di filter → kondisi kolom. */
    public const array STATUSES = [
        'tampil' => 'Tampil di situs',
        'tersembunyi' => 'Tersembunyi',
        'tersedia' => 'Tersedia',
        'habis' => 'Habis',
        'unggulan' => 'Menu unggulan',
    ];

    /** Pilihan urutan → [kolom, arah]. 'manual' = urutan hasil seret (dipakai di situs). */
    public const array SORTS = [
        'manual' => 'Urutan di situs',
        'terbaru' => 'Terbaru ditambahkan',
        'termurah' => 'Harga termurah',
        'termahal' => 'Harga termahal',
        'nama' => 'Nama A–Z',
    ];

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $categoryFilter = '';

    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'urut', except: 'manual')]
    public string $sort = 'manual';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'categoryFilter', 'statusFilter', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'categoryFilter', 'statusFilter', 'sort');
        $this->resetPage();
    }

    /**
     * Seret menu ke urutan baru (FR-44). `$position` = indeks di halaman yang sedang dibuka.
     * Hanya berlaku di tampilan "Urutan di situs" tanpa filter, supaya posisinya tidak ambigu.
     */
    public function sortItem(int|string $id, int $position): void
    {
        if (! $this->canDrag()) {
            return;
        }

        $this->withStoreLock(fn () => SortOrder::move(
            MenuItem::query()->orderBy('sort_order')->orderBy('id')->get(),
            (int) $id,
            ($this->getPage() - 1) * self::PER_PAGE + $position,
        ));
    }

    protected function afterArchive(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $items = $this->query()->paginate(self::PER_PAGE);

        // Halaman di luar jangkauan (mis. setelah arsip) → kembali ke halaman terakhir yang ada.
        if ($items->isEmpty() && $items->currentPage() > 1) {
            $this->setPage($items->lastPage());
            $items = $this->query()->paginate(self::PER_PAGE);
        }

        return view('livewire.admin.menu-list', [
            'items' => $items,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'featuredCount' => MenuItem::query()->where('is_featured', true)->count(),
            'maxFeatured' => MenuItem::MAX_FEATURED,
            'totalMenus' => MenuItem::query()->count(),
            'canDrag' => $this->canDrag(),
            'filtered' => $this->isFiltered(),
        ]);
    }

    private function query(): Builder
    {
        $query = MenuItem::query()->with('category:id,name');
        $search = trim(mb_substr($this->search, 0, 80));

        if ($search !== '') {
            $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        if (ctype_digit($this->categoryFilter)) {
            $query->where('category_id', (int) $this->categoryFilter);
        }

        match ($this->statusFilter) {
            'tampil' => $query->where('is_visible', true),
            'tersembunyi' => $query->where('is_visible', false),
            'tersedia' => $query->where('is_available', true),
            'habis' => $query->where('is_available', false),
            'unggulan' => $query->where('is_featured', true),
            default => null,
        };

        return match ($this->activeSort()) {
            'terbaru' => $query->latest('id'),
            'termurah' => $query->orderBy('price')->orderBy('id'),
            'termahal' => $query->orderByDesc('price')->orderBy('id'),
            'nama' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };
    }

    private function isFiltered(): bool
    {
        return trim($this->search) !== '' || ctype_digit($this->categoryFilter) || array_key_exists($this->statusFilter, self::STATUSES);
    }

    private function canDrag(): bool
    {
        return ! $this->isFiltered() && $this->activeSort() === 'manual';
    }

    /** Nilai urut dari URL yang tidak dikenal diperlakukan sebagai "Urutan di situs". */
    private function activeSort(): string
    {
        return array_key_exists($this->sort, self::SORTS) ? $this->sort : 'manual';
    }
}
