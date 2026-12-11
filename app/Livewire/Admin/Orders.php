<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Orders extends Component
{
    use WithPagination;

    private const array PAGE_SIZES = [10, 20, 50, 100];

    public string $pageSize = '20';

    public string $jumpPage = '';

    #[Locked]
    public int $perPage = 20;

    public string $search = '';

    public string $statusFilter = '';

    public string $fromDate = '';

    public string $toDate = '';

    public string $newStatus = '';

    #[Locked]
    public ?string $buyerPhone = null;

    /** @var list<string> */
    public array $selected = [];

    #[Locked]
    public array $filters = ['search' => '', 'status' => '', 'from' => '', 'to' => ''];

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('manage-orders');
    }

    public function mount(?string $buyerPhone = null): void
    {
        if ($buyerPhone !== null) {
            abort_unless(PhoneNumber::normalize($buyerPhone) === $buyerPhone, 404);
            abort_unless(Order::query()->where('customer_phone', $buyerPhone)->exists(), 404);
        }
        $this->buyerPhone = $buyerPhone;
    }

    public function applyFilters(): void
    {
        $this->validate([
            'search' => ['string', 'max:100'],
            'statusFilter' => ['nullable', Rule::enum(OrderStatus::class)],
            'fromDate' => ['nullable', 'date_format:Y-m-d'],
            'toDate' => ['nullable', 'date_format:Y-m-d', Rule::when($this->fromDate !== '', ['after_or_equal:fromDate'])],
        ]);
        $this->filters = [
            'search' => trim($this->search), 'status' => $this->statusFilter,
            'from' => $this->fromDate, 'to' => $this->toDate,
        ];
        $this->selected = [];
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->applyFilters();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'statusFilter', 'fromDate', 'toDate', 'filters', 'selected');
        $this->resetValidation();
        $this->resetPage();
    }

    public function updatedPaginators(): void
    {
        $this->selected = [];
    }

    public function applyPageSize(): void
    {
        $data = $this->validate([
            'pageSize' => ['required', 'integer', Rule::in(self::PAGE_SIZES)],
        ], ['pageSize.in' => 'Pilih 10, 20, 50, atau 100 pesanan per halaman.']);

        $this->perPage = (int) $data['pageSize'];
        $this->selected = [];
        $this->resetPage();
    }

    public function selectPage(): void
    {
        $ids = $this->query()->paginate($this->perPage)->getCollection()->modelKeys();
        $this->selected = array_map(strval(...), $ids);
    }

    public function jumpToPage(): void
    {
        $lastPage = max(1, (int) ceil($this->query()->count() / $this->perPage));
        $data = $this->validate([
            'jumpPage' => ['required', 'integer', 'min:1', 'max:'.$lastPage],
        ], ['jumpPage.required' => 'Masukkan nomor halaman.', 'jumpPage.integer' => 'Gunakan nomor halaman bulat.',
            'jumpPage.min' => 'Halaman dimulai dari 1.', 'jumpPage.max' => 'Halaman terakhir adalah '.$lastPage.'.']);

        $this->selected = [];
        $this->setPage((int) $data['jumpPage']);
        $this->jumpPage = '';
        $this->dispatch('order-page-jumped');
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function updateSelectedStatus(OrderStatusService $service): void
    {
        $data = $this->validate([
            'selected' => ['required', 'array', 'min:1', 'max:'.$this->perPage],
            'selected.*' => ['required', 'integer', 'min:1', 'distinct'],
            'newStatus' => ['required', Rule::enum(OrderStatus::class)],
        ], ['selected.required' => 'Pilih setidaknya satu pesanan.']);

        if ($this->buyerPhone !== null) {
            abort_unless(Order::query()->where('customer_phone', $this->buyerPhone)->whereKey($data['selected'])->count() === count($data['selected']), 403);
        }

        $count = $service->update($data['selected'], OrderStatus::from($data['newStatus']), auth('admin')->user());
        $this->selected = [];
        $this->newStatus = '';
        session()->flash('status', $count.' pesanan diperbarui.');
    }

    /** @return Builder<Order> */
    private function query(): Builder
    {
        return Order::query()
            ->when($this->buyerPhone !== null, fn (Builder $query) => $query->where('customer_phone', $this->buyerPhone))
            ->when($this->filters['search'] !== '', function (Builder $query): void {
                $search = $this->filters['search'];
                $term = '%'.$search.'%';
                $phone = preg_match('/^\+?[\d\s().-]+$/', $search) ? preg_replace('/\D+/', '', $search) : null;
                if ($phone !== null && str_starts_with($phone, '08')) {
                    $phone = '62'.substr($phone, 1);
                } elseif ($phone !== null && str_starts_with($phone, '8')) {
                    $phone = '62'.$phone;
                }
                $query->where(function (Builder $query) use ($term, $phone): void {
                    $query->whereLike('code', $term)->orWhereLike('customer_name', $term)->orWhereLike('customer_phone', $term)
                        ->when($phone !== null && $phone !== '', fn (Builder $query) => $query->orWhereLike('customer_phone', '%'.$phone.'%'));
                });
            })
            ->when($this->filters['status'] !== '', fn (Builder $query) => $query->where('status', $this->filters['status']))
            ->when($this->filters['from'] !== '', fn (Builder $query) => $query->where('created_at', '>=', CarbonImmutable::parse($this->filters['from'], config('app.timezone'))->startOfDay()))
            ->when($this->filters['to'] !== '', fn (Builder $query) => $query->where('created_at', '<', CarbonImmutable::parse($this->filters['to'], config('app.timezone'))->addDay()->startOfDay()))
            ->latest('created_at')->latest('id');
    }

    public function render(): View
    {
        return view('livewire.admin.orders', [
            'orders' => $this->query()->withSum('items', 'quantity')->paginate($this->perPage),
            'pageSizes' => self::PAGE_SIZES,
            'statuses' => OrderStatus::cases(),
        ]);
    }
}
