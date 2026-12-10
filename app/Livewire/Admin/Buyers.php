<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** Pembeli checkout tanpa akun, satu baris per nomor WA yang sudah dinormalisasi. */
class Buyers extends Component
{
    use WithPagination;

    private const array PAGE_SIZES = [10, 20, 50, 100];

    public string $search = '';

    public string $sort = 'terbaru';

    public string $pageSize = '20';

    public string $jumpPage = '';

    #[Locked]
    public int $perPage = 20;

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('manage-orders');
    }

    public function applyFilters(): void
    {
        $this->validate([
            'search' => ['string', 'max:100'],
            'sort' => ['required', Rule::in(['terbaru', 'terbanyak', 'tersedikit'])],
        ]);
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->applyFilters();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'sort');
        $this->resetValidation();
        $this->resetPage();
    }

    public function applyPageSize(): void
    {
        $data = $this->validate(['pageSize' => ['required', 'integer', Rule::in(self::PAGE_SIZES)]]);
        $this->perPage = (int) $data['pageSize'];
        $this->resetPage();
    }

    public function jumpToPage(): void
    {
        $lastPage = max(1, (int) ceil($this->query()->count() / $this->perPage));
        $data = $this->validate(['jumpPage' => ['required', 'integer', 'min:1', 'max:'.$lastPage]], [
            'jumpPage.required' => 'Masukkan nomor halaman.',
            'jumpPage.integer' => 'Gunakan nomor halaman bulat.',
            'jumpPage.min' => 'Halaman dimulai dari 1.',
            'jumpPage.max' => 'Halaman terakhir adalah '.$lastPage.'.',
        ]);
        $this->setPage((int) $data['jumpPage']);
        $this->jumpPage = '';
        $this->dispatch('buyer-page-jumped');
    }

    /** @return Builder<Order> */
    private function query(): Builder
    {
        $counts = Order::query()->select('customer_phone')
            ->selectRaw('COUNT(*) AS orders_count')->groupBy('customer_phone');

        // Nama dan tanggal berasal dari pesanan terbaru, bukan MAX(nama) atau MAX(id).
        $query = Order::query()
            ->joinSub($counts, 'buyers', fn (JoinClause $join) => $join->on('orders.customer_phone', '=', 'buyers.customer_phone'))
            ->where('orders.id', '=', Order::query()->from('orders as latest')->select('latest.id')
                ->whereColumn('latest.customer_phone', 'buyers.customer_phone')
                ->latest('latest.created_at')->latest('latest.id')->limit(1))
            ->select('orders.id', 'orders.customer_name', 'orders.customer_phone', 'orders.code', 'orders.created_at', 'buyers.orders_count');

        $search = trim(mb_substr($this->search, 0, 100));
        if ($search !== '') {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
            // Pencarian 0812 / +62812 juga cocok dengan nomor tersimpan 62812.
            $phone = preg_match('/^[+\d\s().-]+$/', $search) ? preg_replace('/\D+/', '', $search) : null;
            if ($phone !== null && str_starts_with($phone, '08')) {
                $phone = '62'.substr($phone, 1);
            } elseif ($phone !== null && str_starts_with($phone, '8')) {
                $phone = '62'.$phone;
            }
            $query->where(function (Builder $query) use ($term, $phone): void {
                $query->whereRaw("LOWER(orders.customer_name) LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("orders.customer_phone LIKE ? ESCAPE '!'", [$phone ? '%'.$phone.'%' : $term]);
            });
        }

        if (in_array($this->sort, ['terbanyak', 'tersedikit'], true)) {
            $query->orderBy('buyers.orders_count', $this->sort === 'terbanyak' ? 'desc' : 'asc');
        }

        return $query->latest('orders.created_at')->latest('orders.id');
    }

    public function render(): View
    {
        $buyers = $this->query()->paginate($this->perPage);
        if ($buyers->isEmpty() && $buyers->currentPage() > 1) {
            $this->setPage($buyers->lastPage());
            $buyers = $this->query()->paginate($this->perPage);
        }

        return view('livewire.admin.buyers', ['buyers' => $buyers, 'pageSizes' => self::PAGE_SIZES]);
    }
}
