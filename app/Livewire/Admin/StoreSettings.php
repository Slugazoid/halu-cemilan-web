<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Models\StoreSetting;
use App\Services\ImageService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class StoreSettings extends Component
{
    use WithFileUploads;

    /** Properti unggahan → kolom path di store_settings (halaman Identitas & tampilan). */
    private const array IMAGES = ['logo' => 'logo_path', 'favicon' => 'favicon_path'];

    #[Locked]
    public string $section;

    public array $fields = [];

    public array $buttonLabels = [];

    public $logo = null;

    public $favicon = null;

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('admin-owner');
        abort_if(auth('admin')->user()->must_change_password, 403);
    }

    public function mount(string $section): void
    {
        $this->section = $section;
        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
        $this->fields = $store->only(array_keys($this->fieldRules()));

        foreach (array_keys(config('store.button_labels')) as $key) {
            $this->buttonLabels[$key] = $store->custom_labels[$key] ?? '';
        }
    }

    public function save(): void
    {
        $isOrderSettings = $this->section === 'pengaturan';

        if ($isOrderSettings) {
            $this->normalizeOrderSettings();
        }

        $rules = collect($this->fieldRules())->mapWithKeys(fn (array $rules, string $field): array => ['fields.'.$field => $rules])->all();
        $attributes = [];

        if ($isOrderSettings) {
            foreach (config('store.button_labels') as $key => $label) {
                $rules['buttonLabels.'.$key] = ['nullable', 'string', 'max:40'];
                $attributes['buttonLabels.'.$key] = mb_strtolower($label['field']);
            }
        }

        if ($this->section === 'tampilan') {
            foreach (array_keys(self::IMAGES) as $property) {
                $rules[$property] = ['nullable', ...ImageService::rules()];
            }
        }

        $validated = $this->validate($rules, [
            'fields.whatsapp_number.regex' => 'Nomor WhatsApp harus diawali 628, contoh 6281234567890.',
            'fields.order_code_prefix.regex' => 'Awalan kode pesanan harus 2–3 huruf, contoh HLU.',
        ], $attributes);
        $data = $validated['fields'];

        if ($isOrderSettings) {
            $data['custom_labels'] = array_filter(array_map(
                fn (?string $label): string => trim((string) $label),
                $validated['buttonLabels'] ?? [],
            ), filled(...)) ?: null;
        }

        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);
        $store->update($data);
        $hasImage = $this->queueImages($store);

        $this->redirectRoute('admin.'.$this->section);
        session()->flash('status', $hasImage ? 'Perubahan disimpan. Gambar sedang diproses.' : 'Perubahan disimpan.');
    }

    public function removeImage(string $property): void
    {
        abort_unless($this->section === 'tampilan' && isset(self::IMAGES[$property]), 404);
        $column = self::IMAGES[$property];
        $store = StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID);

        if ($store->{$column}) {
            Storage::disk('public')->delete($store->{$column});
            $store->update([$column => null]);
        }

        $this->redirectRoute('admin.tampilan');
        session()->flash('status', 'Gambar dihapus.');
    }

    private function queueImages(StoreSetting $store): bool
    {
        if ($this->section !== 'tampilan') {
            return false;
        }

        $queued = false;

        foreach (self::IMAGES as $property => $column) {
            if ($this->{$property} !== null) {
                app(ImageService::class)->queue($store, $column, $this->{$property}, $property, 'toko');
                $queued = true;
            }
        }

        return $queued;
    }

    /** Nomor WA dijadikan 628… (BR-29); awalan kode dikapitalkan, kosong = HLU (BR-22). */
    private function normalizeOrderSettings(): void
    {
        if (is_string($this->fields['whatsapp_number'] ?? null)) {
            $this->fields['whatsapp_number'] = Admin::normalizePhone($this->fields['whatsapp_number']);
        }

        $prefix = strtoupper(trim((string) ($this->fields['order_code_prefix'] ?? '')));
        $this->fields['order_code_prefix'] = $prefix === '' ? 'HLU' : $prefix;
    }

    private function fieldRules(): array
    {
        return match ($this->section) {
            'tampilan' => [
                'primary_color' => ['required', 'regex:/^#[a-f0-9]{6}$/i'],
                'accent_color' => ['required', 'regex:/^#[a-f0-9]{6}$/i'],
                'font' => ['required', Rule::in(array_keys(config('theme.fonts')))],
                'theme' => ['required', Rule::in(['netral', 'hangat', 'kontras'])],
            ],
            'pengaturan' => [
                'whatsapp_number' => ['required', 'regex:/^628\d{7,12}$/'],
                'order_code_prefix' => ['required', 'regex:/^[A-Z]{2,3}$/'],
                'message_greeting' => ['nullable', 'string', 'max:200'],
                'message_closing' => ['nullable', 'string', 'max:200'],
                'privacy_policy' => ['nullable', 'string', 'max:30000'],
                'terms' => ['nullable', 'string', 'max:30000'],
            ],
        };
    }

    public function render(): View
    {
        return view('livewire.admin.store-settings', [
            'fieldNames' => array_keys($this->fieldRules()),
            'store' => StoreSetting::query()->findOrFail(StoreSetting::SINGLETON_ID),
        ]);
    }
}
