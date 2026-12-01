<?php

namespace App\Livewire\Admin;

use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\Category;
use App\Models\Discount;
use App\Models\MenuItem;
use App\Services\MenuPricingService;
use App\Support\PublicCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Discounts extends Component
{
    use WithPagination;

    private const array PAGE_SIZES = [10, 20, 50, 100];

    public string $pageSize = '20';

    public string $jumpPage = '';

    #[Locked]
    public int $perPage = 20;

    public array $form = [
        'name' => '', 'type' => 'percent', 'value' => '',
        'starts_at' => '', 'ends_at' => '', 'is_active' => true,
    ];

    public string $targetType = 'menu';

    public array $targetIds = [];

    public string $menuSearch = '';

    public string $search = '';

    public string $statusFilter = '';

    public array $selectedDiscountIds = [];

    #[Locked]
    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    #[Locked]
    public array $deletingIds = [];

    #[Locked]
    public ?int $detailId = null;

    #[Locked]
    public bool $showAllActive = false;

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('admin-owner');
        abort_if(auth('admin')->user()->must_change_password, 403);
    }

    public function mount(?int $discountId = null, bool $showForm = false): void
    {
        $this->showForm = $showForm;
        $this->form['starts_at'] = now()->format('Y-m-d\TH:i');

        if ($discountId !== null) {
            $discount = Discount::query()->with('menuItems', 'categories')->findOrFail($discountId);
            $this->editingId = $discount->id;
            $this->form = [
                'name' => $discount->name, 'type' => $discount->type->value, 'value' => $discount->value,
                'starts_at' => $discount->starts_at->timezone(config('app.timezone'))->format('Y-m-d\TH:i'),
                'ends_at' => $discount->ends_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                'is_active' => $discount->is_active,
            ];
            $this->targetType = $discount->categories->isNotEmpty() ? 'category' : 'menu';
            $targets = $this->targetType === 'category' ? $discount->categories : $discount->menuItems;
            $this->targetIds = array_map(strval(...), $targets->modelKeys());
        }
    }

    public function updatedTargetType(): void
    {
        $this->targetIds = [];
        $this->resetValidation('targetIds');
    }

    public function updatedSearch(): void
    {
        $this->applyFilters();
    }

    public function applyFilters(): void
    {
        $this->validate([
            'search' => ['string', 'max:80'],
            'statusFilter' => ['nullable', Rule::enum(DiscountStatus::class)],
        ]);
        $this->resetPage();
        $this->selectedDiscountIds = [];
    }

    public function updatingPaginators(): void
    {
        $this->selectedDiscountIds = [];
    }

    public function selectPage(): void
    {
        $ids = $this->filteredDiscounts()->latest('id')->paginate($this->perPage)->getCollection()->modelKeys();
        $this->selectedDiscountIds = count(array_intersect($ids, $this->selectedDiscountIds)) === count($ids)
            ? [] : array_map(strval(...), $ids);
    }

    public function applyPageSize(): void
    {
        $data = $this->validate([
            'pageSize' => ['required', 'integer', Rule::in(self::PAGE_SIZES)],
        ], ['pageSize.in' => 'Pilih 10, 20, 50, atau 100 diskon per halaman.']);

        $this->perPage = (int) $data['pageSize'];
        $this->selectedDiscountIds = [];
        $this->resetPage();
    }

    public function jumpToPage(): void
    {
        $lastPage = max(1, (int) ceil($this->filteredDiscounts()->count() / $this->perPage));
        $data = $this->validate([
            'jumpPage' => ['required', 'integer', 'min:1', 'max:'.$lastPage],
        ], ['jumpPage.required' => 'Masukkan nomor halaman.', 'jumpPage.integer' => 'Gunakan nomor halaman bulat.',
            'jumpPage.min' => 'Halaman dimulai dari 1.', 'jumpPage.max' => 'Halaman terakhir adalah '.$lastPage.'.']);

        $this->selectedDiscountIds = [];
        $this->setPage((int) $data['jumpPage']);
        $this->jumpPage = '';
        $this->dispatch('discount-page-jumped');
    }

    public function confirmDeleteSelected(): void
    {
        $data = $this->validate([
            'selectedDiscountIds' => ['required', 'array', 'min:1', 'max:'.$this->perPage],
            'selectedDiscountIds.*' => ['required', 'integer', 'distinct', Rule::exists('discounts', 'id')],
        ]);

        $this->deletingId = null;
        $this->deletingIds = array_map(intval(...), $data['selectedDiscountIds']);
    }

    public function save(): void
    {
        $this->resetValidation('nominalDiscount');
        $this->form['name'] = trim($this->form['name']);
        $data = $this->validate([
            'form' => ['required', 'array:name,type,value,starts_at,ends_at,is_active'],
            'form.name' => ['required', 'string', 'max:80'],
            'form.type' => ['required', Rule::enum(DiscountType::class)],
            'form.value' => ['required', 'integer', 'min:1', 'max:'.($this->form['type'] === 'percent' ? 90 : 4294967295)],
            'form.starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'form.ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:form.starts_at'],
            'form.is_active' => ['required', 'boolean'],
            'targetType' => ['required', Rule::in(['menu', 'category'])],
            'targetIds' => ['required', 'array', 'min:1', 'max:'.($this->targetType === 'category' ? 1 : 100)],
            'targetIds.*' => ['required', 'integer', 'distinct', Rule::exists($this->targetType === 'category' ? 'categories' : 'menu_items', 'id')->withoutTrashed()],
        ], [
            'form.value.max' => $this->form['type'] === 'percent' ? 'Diskon persen maksimal 90%.' : 'Potongan nominal terlalu besar.',
            'form.ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'targetIds.required' => 'Pilih menu atau kategori yang mendapat diskon.',
            'targetIds.*.exists' => 'Menu atau kategori tidak ditemukan atau sudah diarsipkan.',
        ]);

        DB::transaction(function () use ($data): void {
            $menus = MenuItem::query()->when($data['targetType'] === 'category',
                fn (Builder $query) => $query->whereIn('category_id', $data['targetIds']),
                fn (Builder $query) => $query->whereKey($data['targetIds']))->orderBy('id')->lockForUpdate()->get();

            if ($data['form']['type'] === 'fixed') {
                $invalid = $menus->filter(fn (MenuItem $menu): bool => $menu->price <= (int) $data['form']['value']);

                if ($invalid->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'nominalDiscount' => 'Potongan nominal harus lebih kecil dari harga menu: '.$invalid->pluck('name')->implode(', ').'.',
                    ]);
                }
            }

            $attributes = $data['form'];
            $attributes['starts_at'] = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $attributes['starts_at'], config('app.timezone'))->startOfMinute();
            $attributes['ends_at'] = filled($attributes['ends_at'])
                ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $attributes['ends_at'], config('app.timezone'))->startOfMinute()
                : null;
            $discount = $this->editingId === null ? new Discount : Discount::query()->lockForUpdate()->findOrFail($this->editingId);
            $discount->fill($attributes)->save();
            $discount->menuItems()->sync($data['targetType'] === 'menu' ? $data['targetIds'] : []);
            $discount->categories()->sync($data['targetType'] === 'category' ? $data['targetIds'] : []);
            DB::afterCommit(fn () => PublicCache::flush());
        });

        session()->flash('status', 'Diskon disimpan.');
        $this->redirectRoute('admin.promo');
    }

    public function dismissNominalWarning(): void
    {
        $this->resetValidation('nominalDiscount');
    }

    public function toggleActive(int $id): void
    {
        $ids = [$id];
        if (in_array((string) $id, array_map(strval(...), $this->selectedDiscountIds), true)) {
            $data = $this->validate([
                'selectedDiscountIds' => ['required', 'array', 'min:1', 'max:'.$this->perPage],
                'selectedDiscountIds.*' => ['required', 'integer', 'distinct', Rule::exists('discounts', 'id')],
            ]);
            $ids = $data['selectedDiscountIds'];
        }

        DB::transaction(function () use ($id, $ids): void {
            $discounts = Discount::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $clicked = $discounts->firstWhere('id', $id);
            abort_if($clicked === null, 404);
            $active = ! $clicked->is_active;
            foreach ($discounts as $discount) {
                $discount->update(['is_active' => $active]);
            }
        });
        session()->flash('status', count($ids) > 1 ? 'Status aktif diskon terpilih diperbarui.' : 'Status aktif diskon diperbarui.');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = Discount::query()->findOrFail($id)->id;
        $this->deletingIds = [$this->deletingId];
    }

    public function showDetail(int $id): void
    {
        $this->showAllActive = false;
        $this->detailId = Discount::query()->findOrFail($id)->id;
    }

    public function showActiveDetails(): void
    {
        $this->detailId = null;
        $this->showAllActive = true;
    }

    public function closeActiveDetails(): void
    {
        $this->showAllActive = false;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->deletingIds = [];
    }

    public function delete(): void
    {
        abort_if($this->deletingIds === [], 422);
        DB::transaction(function (): void {
            foreach (Discount::query()->whereKey($this->deletingIds)->orderBy('id')->lockForUpdate()->get() as $discount) {
                $discount->delete();
            }
        });
        $this->cancelDelete();
        $this->selectedDiscountIds = [];
        $this->resetPage();
        session()->flash('status', 'Diskon dihapus. Rincian pesanan yang sudah tercatat tetap tersimpan.');
    }

    public function render(): View
    {
        if ($this->showForm) {
            return view('livewire.admin.discount-form', [
                'menus' => MenuItem::query()
                    ->when(trim($this->menuSearch) !== '', fn (Builder $query) => $query->whereLike('name', '%'.mb_substr(trim($this->menuSearch), 0, 80).'%'))
                    ->orderBy('name')->get(['id', 'name', 'price']),
                'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
                'pricePreview' => $this->pricePreview(),
            ]);
        }

        $detail = $this->detailId === null ? null : Discount::query()->with('categories:id,name')->findOrFail($this->detailId);
        $detailMenus = $detail === null ? collect() : MenuItem::query()
            ->with('discounts', 'category.discounts')
            ->where(fn (Builder $query) => $query
                ->whereHas('discounts', fn (Builder $query) => $query->whereKey($detail->id))
                ->orWhereHas('category.discounts', fn (Builder $query) => $query->whereKey($detail->id)))
            ->orderBy('name')->get(['id', 'category_id', 'name', 'price']);

        return view('livewire.admin.discounts', [
            'discounts' => $this->filteredDiscounts()->with('menuItems:id,name', 'categories:id,name')->latest('id')->paginate($this->perPage),
            'pageSizes' => self::PAGE_SIZES,
            'statuses' => DiscountStatus::cases(),
            'deletingDiscount' => $this->deletingId === null ? null : Discount::query()->find($this->deletingId),
            'detailDiscount' => $detail,
            'detailPrices' => $detail === null ? collect() : $this->detailPrices($detailMenus, $detail),
            'activeDetails' => $this->showAllActive ? $this->activeDetails() : collect(),
        ]);
    }

    private function pricePreview(): Collection
    {
        $type = DiscountType::tryFrom((string) $this->form['type']);
        $value = filter_var($this->form['value'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $type === DiscountType::Percent ? 90 : 4294967295]]);
        $draft = $type !== null && $value !== false ? new Discount(['type' => $type, 'value' => $value]) : null;
        $menus = MenuItem::query()
            ->when($this->targetType === 'category',
                fn (Builder $query) => $query->whereIn('category_id', array_slice($this->targetIds, 0, 1)),
                fn (Builder $query) => $query->whereKey(array_slice($this->targetIds, 0, 100)))
            ->orderBy('name')->get(['id', 'name', 'price']);

        return $this->pricesForMenus($menus, $draft);
    }

    private function detailPrices(Collection $menus, Discount $discount): Collection
    {
        $pricing = app(MenuPricingService::class);
        $at = now();

        return $this->pricesForMenus($menus, $discount)->map(function (array $preview) use ($menus, $discount, $pricing, $at): array {
            $menu = $menus->firstWhere('id', $preview['id']);
            $actual = $pricing->calculate($menu, at: $at);
            $related = $menu->discounts->concat($menu->category?->discounts ?? [])->unique('id')->sortBy('id');
            $winner = $related->firstWhere('id', $actual['discount_id']);
            $indicator = match (true) {
                $preview['price'] === null => 'invalid',
                $discount->status($at) !== DiscountStatus::Active => 'inactive',
                $actual['discount_id'] === $discount->id => 'applied',
                $actual['discount_id'] !== null && $actual['unit_price'] < $preview['price'] => 'overridden',
                $actual['discount_id'] !== null => 'equal',
                default => 'normal',
            };

            return [...$preview, 'actual_price' => $actual['unit_price'], 'applied_discount_name' => $winner?->name,
                'indicator' => $indicator];
        });
    }

    private function pricesForMenus(Collection $menus, ?Discount $draft): Collection
    {
        $pricing = app(MenuPricingService::class);

        return $menus->map(function (MenuItem $menu) use ($draft, $pricing): array {
            $valid = $draft !== null && ($draft->type !== DiscountType::Fixed || $draft->value < $menu->price);
            $price = $valid ? $pricing->discountedPrice($menu->price, $draft) : null;

            return ['id' => $menu->id, 'name' => $menu->name, 'base_price' => $menu->price,
                'price' => $price, 'savings' => $price === null ? null : $menu->price - $price];
        });
    }

    private function activeDetails(): Collection
    {
        $at = now();
        $discounts = Discount::query()->activeAt($at)->with('categories:id,name')->orderBy('name')->get();
        $menus = MenuItem::query()->with('discounts', 'category.discounts')
            ->where(fn (Builder $query) => $query
                ->whereHas('discounts', fn (Builder $query) => $query->activeAt($at))
                ->orWhereHas('category.discounts', fn (Builder $query) => $query->activeAt($at)))
            ->orderBy('name')->get(['id', 'category_id', 'name', 'price']);

        return $discounts->map(function (Discount $discount) use ($menus): array {
            $targets = $menus->filter(fn (MenuItem $menu): bool => $menu->discounts->contains('id', $discount->id)
                || ($menu->category?->discounts->contains('id', $discount->id) ?? false));

            return ['discount' => $discount, 'prices' => $this->detailPrices($targets, $discount)];
        });
    }

    private function filteredDiscounts(): Builder
    {
        $at = now();
        $query = Discount::query()
            ->when($this->search !== '', fn (Builder $query) => $query->whereLike('name', '%'.mb_substr($this->search, 0, 80).'%'));

        match ($this->statusFilter) {
            'active' => $query->activeAt($at),
            'scheduled' => $query->where('is_active', true)->where('starts_at', '>', $at),
            'expired' => $query->where('is_active', true)->where('ends_at', '<=', $at),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        return $query;
    }
}
