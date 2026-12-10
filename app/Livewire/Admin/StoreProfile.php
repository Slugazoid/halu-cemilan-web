<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\LocksStore;
use App\Models\StoreSetting;
use App\Services\ImageService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Profil toko: hero, tentang kami, lokasi & jam buka, sosial media, pengiriman (FR-01–04, FR-08). */
class StoreProfile extends Component
{
    use LocksStore, WithFileUploads;

    private const array TEXT_FIELDS = [
        'name', 'tagline', 'description', 'address', 'city', 'maps_url', 'shipping_couriers', 'shipping_info',
    ];

    /** Properti unggahan → kolom path di store_settings. */
    private const array PHOTOS = ['cover' => 'cover_path', 'aboutPhoto' => 'about_photo_path'];

    public array $fields = [];

    /** Keunggulan, satu baris = satu poin. */
    public string $highlights = '';

    public array $hours = [];

    public array $socials = [];

    public $cover = null;

    public $aboutPhoto = null;

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('admin-owner');
    }

    public function mount(): void
    {
        $store = $this->store();
        $this->fields = array_map(fn ($value) => $value ?? '', $store->only(self::TEXT_FIELDS));
        $this->highlights = implode("\n", $store->highlights ?? []);

        foreach (array_keys(StoreSetting::DAYS) as $day) {
            $this->hours[$day] = is_array($store->opening_hours) ? ($store->opening_hours[$day] ?? '') : '';
        }

        foreach (array_keys(StoreSetting::SOCIALS) as $key) {
            $this->socials[$key] = $store->social_links[$key] ?? '';
        }
    }

    public function save(): void
    {
        $rules = [
            'fields.name' => ['required', 'string', 'max:100'],
            'fields.tagline' => ['nullable', 'string', 'max:150'],
            'fields.description' => ['nullable', 'string', 'max:8000'],
            'fields.address' => ['nullable', 'string', 'max:1000'],
            'fields.city' => ['nullable', 'string', 'max:100'],
            'fields.maps_url' => ['nullable', 'url:https', 'max:255'],
            'fields.shipping_couriers' => ['nullable', 'string', 'max:255'],
            'fields.shipping_info' => ['nullable', 'string', 'max:1500'],
            'highlights' => ['nullable', 'string', 'max:1000'],
            'cover' => ['nullable', ...ImageService::rules()],
            'aboutPhoto' => ['nullable', ...ImageService::rules()],
        ];
        $attributes = ['fields.name' => 'nama toko', 'fields.maps_url' => 'tautan Google Maps', 'cover' => 'foto sampul', 'aboutPhoto' => 'foto tentang kami'];

        foreach (StoreSetting::DAYS as $day => $label) {
            $rules['hours.'.$day] = ['nullable', 'string', 'max:50'];
            $attributes['hours.'.$day] = 'jam buka '.$label;
        }

        foreach (StoreSetting::SOCIALS as $key => $label) {
            $rules['socials.'.$key] = ['nullable', 'url:https', 'max:255'];
            $attributes['socials.'.$key] = 'tautan '.$label;
        }

        $this->validate($rules, [], $attributes);

        $data = array_map(
            fn (?string $value): ?string => filled($value) ? trim($value) : null,
            array_intersect_key($this->fields, array_flip(self::TEXT_FIELDS)),
        );
        $data['highlights'] = $this->filledOnly(preg_split('/\R/', $this->highlights));
        $data['opening_hours'] = $this->filledOnly(array_intersect_key($this->hours, StoreSetting::DAYS), true);
        $data['social_links'] = $this->filledOnly(array_intersect_key($this->socials, StoreSetting::SOCIALS), true);

        $store = $this->withStoreLock(function () use ($data): StoreSetting {
            $store = $this->store();
            $store->update($data);

            return $store;
        });

        $hasPhoto = false;

        foreach (self::PHOTOS as $property => $column) {
            if ($this->{$property} !== null) {
                app(ImageService::class)->queue($store, $column, $this->{$property}, str_replace('_path', '', $column), 'toko');
                $hasPhoto = true;
            }
        }

        $this->reset('cover', 'aboutPhoto');
        session()->flash('status', $hasPhoto ? 'Profil disimpan. Foto sedang diproses.' : 'Profil disimpan.');
    }

    public function removePhoto(string $property): void
    {
        abort_unless(isset(self::PHOTOS[$property]), 404);
        $column = self::PHOTOS[$property];

        $this->withStoreLock(function () use ($column): void {
            $store = $this->store();

            if ($store->{$column}) {
                Storage::disk('public')->delete($store->{$column});
                $store->update([$column => null]);
            }
        });

        session()->flash('status', 'Foto dihapus.');
    }

    public function render(): View
    {
        return view('livewire.admin.store-profile', ['store' => $this->store()]);
    }

    private function store(): StoreSetting
    {
        return StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
    }

    /** Buang isian kosong; hasil kosong disimpan sebagai null. */
    private function filledOnly(array $values, bool $keepKeys = false): ?array
    {
        $values = array_filter(array_map(fn (?string $value): string => trim((string) $value), $values), filled(...));

        return ($keepKeys ? $values : array_values($values)) ?: null;
    }
}
