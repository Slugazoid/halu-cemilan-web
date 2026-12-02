<?php

namespace App\Livewire\Admin;

use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\PromoCode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PromoCodes extends Component
{
    use WithPagination;

    public array $form = ['code' => '', 'type' => 'percent', 'value' => '', 'max_discount' => '', 'min_spend' => '',
        'quota' => '', 'per_customer_limit' => 1, 'new_customers_only' => false, 'starts_at' => '', 'ends_at' => '', 'is_active' => true];

    public string $search = '';

    public string $statusFilter = '';

    public string $pageSize = '20';

    public string $jumpPage = '';

    #[Locked]
    public int $perPage = 20;

    #[Locked]
    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    #[Locked]
    public array $deletingIds = [];

    public array $selected = [];

    public function updatingPaginators(): void
    {
        $this->selected = [];
    }

    public function selectPage(): void
    {
        $ids = $this->query()->paginate($this->perPage)->getCollection()->modelKeys();
        $this->selected = count(array_intersect($ids, $this->selected)) === count($ids) ? [] : array_map(strval(...), $ids);
    }

    private function validateSelection(): array
    {
        return $this->validate([
            'selected' => ['required', 'array', 'min:1', 'max:'.$this->perPage],
            'selected.*' => ['required', 'integer', 'distinct', Rule::exists('promo_codes', 'id')],
        ])['selected'];
    }

    public function confirmDeleteSelected(): void
    {
        $this->resetValidation('deletePromo');
        $this->deletingIds = array_map(intval(...), $this->validateSelection());
        $this->deletingId = null;
    }

    #[Locked]
    public ?int $detailId = null;

    #[Locked]
    public bool $showAllActive = false;

    public function showActiveCodes(): void
    {
        $this->detailId = null;
        $this->showAllActive = true;
    }

    public function closeActiveCodes(): void
    {
        $this->showAllActive = false;
    }

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('admin-owner');
        abort_if(auth('admin')->user()->must_change_password, 403);
    }

    public function mount(?int $promoId = null, bool $showForm = false): void
    {
        $this->showForm = $showForm;
        $this->form['starts_at'] = now()->format('Y-m-d\TH:i');
        if ($promoId !== null) {
            $promo = PromoCode::query()->findOrFail($promoId);
            $this->editingId = $promo->id;
            foreach (array_keys($this->form) as $key) {
                $this->form[$key] = match ($key) {
                    'type' => $promo->type->value,
                    'starts_at', 'ends_at' => $promo->$key?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                    default => $promo->$key ?? '',
                };
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->applyFilters();
    }

    public function applyFilters(): void
    {
        $this->selected = [];
        $this->validate(['search' => ['string', 'max:80'], 'statusFilter' => ['nullable', Rule::enum(DiscountStatus::class)]]);
        $this->resetPage();
    }

    public function applyPageSize(): void
    {
        $this->selected = [];
        $this->validate(['pageSize' => ['required', Rule::in(['10', '20', '50', '100'])]]);
        $this->perPage = (int) $this->pageSize;
        $this->resetPage();
    }

    public function jumpToPage(): void
    {
        $last = max(1, (int) ceil($this->query()->count() / $this->perPage));
        $this->validate(['jumpPage' => ['required', 'integer', 'min:1', 'max:'.$last]]);
        $this->setPage((int) $this->jumpPage);
        $this->selected = [];
        $this->jumpPage = '';
        $this->dispatch('promo-page-jumped');
    }

    public function save(): void
    {
        $this->form['code'] = strtoupper(trim((string) $this->form['code']));
        $data = $this->validate([
            'form' => ['required', 'array:code,type,value,max_discount,min_spend,quota,per_customer_limit,new_customers_only,starts_at,ends_at,is_active'],
            'form.code' => ['required', 'regex:/^[A-Z0-9]{4,20}$/', Rule::unique('promo_codes', 'code')->ignore($this->editingId)],
            'form.type' => ['required', Rule::enum(DiscountType::class)],
            'form.value' => ['required', 'integer', 'min:1', 'max:'.($this->form['type'] === 'percent' ? 100 : 4294967295)],
            'form.max_discount' => [Rule::excludeIf($this->form['type'] !== 'percent'), 'required', 'integer', 'min:1', 'max:4294967295'],
            'form.min_spend' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'form.quota' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'form.per_customer_limit' => ['required', 'integer', 'min:1', 'max:255'],
            'form.new_customers_only' => ['required', 'boolean'],
            'form.starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'form.ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:form.starts_at'],
            'form.is_active' => ['required', 'boolean'],
        ], ['form.code.regex' => 'Gunakan 4–20 huruf atau angka tanpa spasi.', 'form.code.unique' => 'Kode promo sudah digunakan.',
            'form.max_discount.required' => 'Isi batas maksimal potongan untuk promo persen.',
            'form.quota.min' => 'Isi kuota minimal 1 atau kosongkan untuk tanpa batas.',
            'form.ends_at.after' => 'Waktu selesai harus setelah waktu mulai.'])['form'];
        foreach (['max_discount', 'min_spend', 'quota', 'ends_at'] as $key) {
            $data[$key] = filled($data[$key] ?? null) ? $data[$key] : null;
        }
        $data['starts_at'] = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['starts_at'], config('app.timezone'))->startOfMinute();
        $data['ends_at'] = $data['ends_at'] === null ? null : CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['ends_at'], config('app.timezone'))->startOfMinute();
        DB::transaction(function () use ($data): void {
            $promo = $this->editingId === null ? new PromoCode : PromoCode::query()->lockForUpdate()->findOrFail($this->editingId);
            if ($promo->exists && ($promo->used_count > 0 || $promo->orders()->exists()) && $promo->code !== $data['code']) {
                throw ValidationException::withMessages(['form.code' => 'Kode yang sudah dipakai tidak boleh diganti. Buat kode baru.']);
            }
            if ($data['quota'] !== null && (int) $data['quota'] < $promo->used_count) {
                throw ValidationException::withMessages(['form.quota' => 'Kuota tidak boleh lebih kecil dari jumlah pemakaian.']);
            }
            $promo->fill($data)->save();
        });
        session()->flash('status', 'Kode promo disimpan.');
        $this->redirectRoute('admin.promo-codes.index');
    }

    public function toggleActive(int $id): void
    {
        $ids = in_array((string) $id, array_map(strval(...), $this->selected), true) ? $this->validateSelection() : [$id];
        DB::transaction(function () use ($id, $ids): void {
            $promos = PromoCode::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $clicked = $promos->firstWhere('id', $id);
            abort_if($clicked === null, 404);
            $active = ! $clicked->is_active;
            foreach ($promos as $promo) {
                $promo->update(['is_active' => $active]);
            }
        });
        session()->flash('status', 'Status kode promo diperbarui.');
    }

    public function showDetail(int $id): void
    {
        $this->showAllActive = false;
        $this->detailId = PromoCode::query()->findOrFail($id)->id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->resetValidation('deletePromo');
        $this->deletingId = PromoCode::query()->findOrFail($id)->id;
        $this->deletingIds = [$this->deletingId];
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
            $promos = PromoCode::query()->whereKey($this->deletingIds)->orderBy('id')->lockForUpdate()->get();
            foreach ($promos as $promo) {
                if ($promo->used_count > 0 || $promo->orders()->exists()) {
                    throw ValidationException::withMessages(['deletePromo' => 'Kode '.$promo->code.' sudah dipakai. Nonaktifkan agar riwayat pemakaian tetap tersimpan.']);
                }
            }
            foreach ($promos as $promo) {
                $promo->delete();
            }
        });
        $this->cancelDelete();
        $this->selected = [];
        $this->resetPage();
        session()->flash('status', 'Kode promo dihapus.');
    }

    private function query(): Builder
    {
        $at = now();
        $query = PromoCode::query()->when($this->search !== '', fn (Builder $q) => $q->whereLike('code', '%'.mb_substr($this->search, 0, 80).'%'));
        match ($this->statusFilter) {
            'active' => $query->activeAt($at),
            'scheduled' => $query->where('is_active', true)->where('starts_at', '>', $at),
            'expired' => $query->where('is_active', true)->where('ends_at', '<=', $at),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        return $query->latest('id');
    }

    public function render(): View
    {
        return $this->showForm ? view('livewire.admin.promo-code-form') : view('livewire.admin.promo-codes', [
            'promos' => $this->query()->paginate($this->perPage), 'statuses' => DiscountStatus::cases(),
            'detail' => $this->detailId === null ? null : PromoCode::query()->findOrFail($this->detailId),
            'deleting' => $this->deletingId === null ? null : PromoCode::query()->findOrFail($this->deletingId),
            'activeCodes' => $this->showAllActive ? PromoCode::query()->activeAt(now())->orderBy('code')->get() : collect(),
        ]);
    }
}
