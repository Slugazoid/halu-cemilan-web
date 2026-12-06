<?php

namespace App\Livewire\Admin;

use App\Enums\BannerLinkType;
use App\Enums\DiscountStatus;
use App\Livewire\Admin\Concerns\LocksStore;
use App\Models\Banner;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\PromoCode;
use App\Services\ImageService;
use App\Support\SortOrder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Banners extends Component
{
    use LocksStore, WithFileUploads, WithPagination;

    public array $form = ['title' => '', 'alt_text' => '', 'link_type' => 'none', 'target_id' => '',
        'starts_at' => '', 'ends_at' => '', 'is_active' => true];

    public $photo = null;

    public string $search = '';

    public string $statusFilter = '';

    public string $targetSearch = '';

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
    public ?int $detailId = null;

    public function mount(?int $bannerId = null, bool $showForm = false): void
    {
        $this->showForm = $showForm;
        if ($bannerId !== null) {
            $banner = Banner::query()->findOrFail($bannerId);
            $this->editingId = $banner->id;
            foreach (array_keys($this->form) as $key) {
                $this->form[$key] = match ($key) {
                    'link_type' => $banner->link_type->value,
                    'starts_at', 'ends_at' => $banner->$key?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                    default => $banner->$key ?? '',
                };
            }
        }
    }

    public function updatedFormLinkType(): void
    {
        $this->form['target_id'] = '';
        $this->targetSearch = '';
        $this->resetValidation('form.target_id');
    }

    public function updatedSearch(): void
    {
        $this->applyFilters();
    }

    public function applyFilters(): void
    {
        $this->validate(['search' => ['string', 'max:80'], 'statusFilter' => ['nullable', Rule::enum(DiscountStatus::class)]]);
        $this->resetPage();
    }

    public function applyPageSize(): void
    {
        $this->validate(['pageSize' => ['required', Rule::in(['10', '20', '50', '100'])]]);
        $this->perPage = (int) $this->pageSize;
        $this->resetPage();
    }

    public function jumpToPage(): void
    {
        $last = max(1, (int) ceil($this->query()->count() / $this->perPage));
        $this->validate(['jumpPage' => ['required', 'integer', 'min:1', 'max:'.$last]]);
        $this->setPage((int) $this->jumpPage);
        $this->jumpPage = '';
        $this->dispatch('banner-page-jumped');
    }

    public function save(): void
    {
        $this->resetValidation('activeLimit');
        $data = $this->validate([
            'form' => ['required', 'array:title,alt_text,link_type,target_id,starts_at,ends_at,is_active'],
            'form.title' => ['required', 'string', 'max:80'],
            'form.alt_text' => ['required', 'string', 'max:125'],
            'form.link_type' => ['required', Rule::enum(BannerLinkType::class)],
            'form.target_id' => [Rule::excludeIf(in_array($this->form['link_type'], ['none', 'promo_page'], true)), 'required', 'integer', 'min:1'],
            'form.starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'form.ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when(filled($this->form['starts_at']), 'after:form.starts_at')],
            'form.is_active' => ['required', 'boolean'],
            'photo' => [$this->editingId === null ? 'required' : 'nullable', ...ImageService::bannerRules()],
        ], [
            'photo.required' => 'Pilih gambar banner.',
            'photo.max' => 'Ukuran gambar maksimal 2 MB.',
            'photo.dimensions' => 'Gunakan gambar dengan rasio 2:1, misalnya 1200 × 600 piksel.',
            'photo.mimes' => 'Gunakan gambar JPG, PNG, atau WebP.',
            'form.ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ], ['form.title' => 'judul internal', 'form.alt_text' => 'teks alt', 'form.target_id' => 'tujuan banner', 'photo' => 'gambar banner'])['form'];

        foreach (['title', 'alt_text'] as $key) {
            $data[$key] = trim($data[$key]);
        }
        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = filled($data[$key])
                ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data[$key], config('app.timezone'))->startOfMinute() : null;
        }
        $data['target_id'] = isset($data['target_id']) ? (int) $data['target_id'] : null;
        $banner = $this->withStoreLock(function () use ($data): Banner {
            if ($data['target_id'] !== null && ! $this->targetQuery($data['link_type'])?->whereKey($data['target_id'])->exists()) {
                throw ValidationException::withMessages(['form.target_id' => 'Tujuan tidak tersedia. Pilih tujuan lain.']);
            }
            $this->ensureActiveLimit((bool) $data['is_active'], $this->editingId);
            $banner = $this->editingId === null ? new Banner(['image_path' => '', 'sort_order' => SortOrder::next(Banner::class)])
                : Banner::query()->findOrFail($this->editingId);
            $banner->fill($data)->save();

            return $banner;
        });
        if ($this->photo !== null) {
            app(ImageService::class)->queue($banner, 'image_path', $this->photo, $banner->title, 'banners');
        }
        session()->flash('status', $this->photo !== null ? 'Banner disimpan. Gambar sedang diproses.' : 'Banner disimpan.');
        $this->redirectRoute('admin.banner');
    }

    private function ensureActiveLimit(bool $active, ?int $except = null): void
    {
        if ($active && Banner::query()->where('is_active', true)->when($except !== null, fn (Builder $q) => $q->where('id', '!=', $except))->count() >= Banner::MAX_ACTIVE) {
            throw ValidationException::withMessages(['activeLimit' => 'Maksimal 5 banner diaktifkan. Nonaktifkan salah satu banner terlebih dahulu.']);
        }
    }

    public function closeActiveLimit(): void
    {
        $this->resetValidation('activeLimit');
    }

    public function toggleActive(int $id): void
    {
        $this->resetValidation('activeLimit');
        $this->withStoreLock(function () use ($id): void {
            $banner = Banner::query()->findOrFail($id);
            $this->ensureActiveLimit(! $banner->is_active, $id);
            $banner->update(['is_active' => ! $banner->is_active]);
        });
        session()->flash('status', 'Status banner diperbarui.');
    }

    public function sortBanner(int|string $id, int $position): void
    {
        $this->resetValidation('sorting');
        if ($this->search !== '' || $this->statusFilter !== '') {
            throw ValidationException::withMessages(['sorting' => 'Kosongkan pencarian dan filter sebelum mengatur urutan.']);
        }
        $this->withStoreLock(function () use ($id, $position): void {
            $page = $this->query()->paginate($this->perPage);
            abort_unless($page->getCollection()->contains('id', (int) $id), 404);
            abort_if($position < 0 || $position >= $page->count(), 422);
            SortOrder::move(Banner::query()->orderBy('sort_order')->orderBy('id')->get(), (int) $id, ($page->currentPage() - 1) * $this->perPage + $position);
        });
        session()->flash('status', 'Urutan banner diperbarui.');
    }

    public function showDetail(int $id): void
    {
        $this->detailId = Banner::query()->findOrFail($id)->id;
    }

    public function closeDetail(): void
    {
        $this->detailId = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = Banner::query()->findOrFail($id)->id;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
    }

    public function delete(): void
    {
        abort_if($this->deletingId === null, 422);
        $path = $this->withStoreLock(function (): string {
            $banner = Banner::query()->findOrFail($this->deletingId);
            $path = $banner->image_path;
            $banner->delete();

            return $path;
        });
        if ($path !== '') {
            Storage::disk('public')->delete($path);
        }
        $this->deletingId = null;
        $this->detailId = null;
        $this->resetPage();
        session()->flash('status', 'Banner dihapus.');
    }

    private function targetQuery(string $type): ?Builder
    {
        return match ($type) {
            'menu' => MenuItem::query()->visible()->whereHas('category'),
            'category' => Category::query()->withVisibleMenus(),
            'promo_code' => PromoCode::query(),
            default => null,
        };
    }

    private function targetOptions(): Collection
    {
        $query = $this->targetQuery((string) $this->form['link_type']);
        if ($query === null) {
            return collect();
        }
        $label = $this->form['link_type'] === 'promo_code' ? 'code' : 'name';
        $options = (clone $query)->when($this->targetSearch !== '', fn (Builder $q) => $q->whereLike($label, '%'.mb_substr($this->targetSearch, 0, 80).'%'))
            ->orderBy($label)->limit(50)->get(['id', $label]);
        if (filled($this->form['target_id']) && ! $options->contains('id', (int) $this->form['target_id'])) {
            $selected = $query->whereKey($this->form['target_id'])->first(['id', $label]);
            if ($selected !== null) {
                $options->prepend($selected);
            }
        }

        return $options->map(fn ($row) => ['id' => $row->id, 'label' => $row->$label]);
    }

    private function query(): Builder
    {
        $at = now();
        $query = Banner::query()->when($this->search !== '', fn (Builder $q) => $q->whereLike('title', '%'.mb_substr($this->search, 0, 80).'%'));
        match ($this->statusFilter) {
            'active' => $query->activeAt($at),
            'scheduled' => $query->where('is_active', true)->where('starts_at', '>', $at)->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at)),
            'expired' => $query->where('is_active', true)->where('ends_at', '<=', $at),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function render(): View
    {
        $targets = ['menuTarget', 'categoryTarget', 'promoCodeTarget'];
        if ($this->showForm) {
            return view('livewire.admin.banner-form', [
                'editing' => $this->editingId === null ? null : Banner::query()->findOrFail($this->editingId),
                'targetOptions' => $this->targetOptions(),
            ]);
        }

        return view('livewire.admin.banners', [
            'banners' => $this->query()->with($targets)->paginate($this->perPage),
            'statuses' => DiscountStatus::cases(),
            'activeCount' => Banner::query()->where('is_active', true)->count(),
            'displayableIds' => Banner::query()->displayableAt(now())->pluck('id')->all(),
            'detail' => $this->detailId === null ? null : Banner::query()->with($targets)->findOrFail($this->detailId),
            'deleting' => $this->deletingId === null ? null : Banner::query()->findOrFail($this->deletingId),
        ]);
    }
}
