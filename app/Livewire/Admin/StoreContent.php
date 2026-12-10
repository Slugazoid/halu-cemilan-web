<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\LocksStore;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Testimonial;
use App\Services\ImageService;
use App\Support\SortOrder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Konten tambahan profil: galeri (FR-05), testimoni (FR-06), FAQ (FR-07). */
class StoreContent extends Component
{
    use LocksStore, WithFileUploads;

    public $galleryPhoto = null;

    public string $galleryAlt = '';

    public array $testimonial = ['name' => '', 'quote' => '', 'is_visible' => true];

    public $testimonialPhoto = null;

    #[Locked]
    public ?int $testimonialId = null;

    public array $faq = ['question' => '', 'answer' => '', 'is_visible' => true];

    #[Locked]
    public ?int $faqId = null;

    public function boot(): void
    {
        Gate::forUser(auth('admin')->user())->authorize('admin-owner');
    }

    public function addImage(): void
    {
        $this->validate(
            ['galleryPhoto' => ['required', ...ImageService::rules()], 'galleryAlt' => ['required', 'string', 'max:125']],
            [],
            ['galleryPhoto' => 'foto', 'galleryAlt' => 'keterangan foto'],
        );

        $image = $this->withStoreLock(function (): GalleryImage {
            if (GalleryImage::query()->count() >= GalleryImage::MAX_IMAGES) {
                throw ValidationException::withMessages(['galleryPhoto' => 'Galeri maksimal 12 foto. Hapus salah satu dulu.']);
            }

            // path diisi job konversi WebP; sementara kosong.
            return GalleryImage::query()->create([
                'path' => '', 'alt' => trim($this->galleryAlt), 'sort_order' => SortOrder::next(GalleryImage::class),
            ]);
        });

        app(ImageService::class)->queue($image, 'path', $this->galleryPhoto, 'galeri', 'galeri');

        $this->reset('galleryPhoto', 'galleryAlt');
        session()->flash('status', 'Foto ditambahkan dan sedang diproses.');
    }

    public function deleteImage(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $image = GalleryImage::query()->findOrFail($id);

            if ($image->path) {
                Storage::disk('public')->delete($image->path);
            }

            $image->delete();
        });

        session()->flash('status', 'Foto galeri dihapus.');
    }

    public function sortImage(int|string $id, int $position): void
    {
        $this->move(GalleryImage::class, (int) $id, $position);
    }

    public function saveTestimonial(): void
    {
        $this->validate([
            'testimonial.name' => ['required', 'string', 'max:50'],
            'testimonial.quote' => ['required', 'string', 'max:500'],
            'testimonial.is_visible' => ['boolean'],
            'testimonialPhoto' => ['nullable', ...ImageService::rules()],
        ], [], ['testimonial.name' => 'nama', 'testimonial.quote' => 'isi testimoni', 'testimonialPhoto' => 'foto']);

        $row = $this->saveRow(Testimonial::class, $this->testimonialId, [
            'name' => trim($this->testimonial['name']),
            'quote' => trim($this->testimonial['quote']),
            'is_visible' => (bool) $this->testimonial['is_visible'],
        ]);

        if ($this->testimonialPhoto !== null) {
            app(ImageService::class)->queue($row, 'photo_path', $this->testimonialPhoto, 'testimoni', 'testimoni');
        }

        $this->cancelTestimonial();
        session()->flash('status', 'Testimoni disimpan.');
    }

    public function editTestimonial(int $id): void
    {
        $this->resetValidation();
        $this->testimonial = Testimonial::query()->findOrFail($id)->only(['name', 'quote', 'is_visible']);
        $this->testimonialId = $id;
    }

    public function cancelTestimonial(): void
    {
        $this->reset('testimonial', 'testimonialId', 'testimonialPhoto');
        $this->resetValidation();
    }

    public function deleteTestimonial(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $row = Testimonial::query()->findOrFail($id);

            if ($row->photo_path) {
                Storage::disk('public')->delete($row->photo_path);
            }

            $row->delete();
        });

        if ($this->testimonialId === $id) {
            $this->cancelTestimonial();
        }

        session()->flash('status', 'Testimoni dihapus.');
    }

    public function sortTestimonial(int|string $id, int $position): void
    {
        $this->move(Testimonial::class, (int) $id, $position);
    }

    public function saveFaq(): void
    {
        $this->validate([
            'faq.question' => ['required', 'string', 'max:200'],
            'faq.answer' => ['required', 'string', 'max:2000'],
            'faq.is_visible' => ['boolean'],
        ], [], ['faq.question' => 'pertanyaan', 'faq.answer' => 'jawaban']);

        $this->saveRow(Faq::class, $this->faqId, [
            'question' => trim($this->faq['question']),
            'answer' => trim($this->faq['answer']),
            'is_visible' => (bool) $this->faq['is_visible'],
        ]);

        $this->cancelFaq();
        session()->flash('status', 'FAQ disimpan.');
    }

    public function editFaq(int $id): void
    {
        $this->resetValidation();
        $this->faq = Faq::query()->findOrFail($id)->only(['question', 'answer', 'is_visible']);
        $this->faqId = $id;
    }

    public function cancelFaq(): void
    {
        $this->reset('faq', 'faqId');
        $this->resetValidation();
    }

    public function deleteFaq(int $id): void
    {
        $this->withStoreLock(fn () => Faq::query()->findOrFail($id)->delete());

        if ($this->faqId === $id) {
            $this->cancelFaq();
        }

        session()->flash('status', 'FAQ dihapus.');
    }

    public function sortFaq(int|string $id, int $position): void
    {
        $this->move(Faq::class, (int) $id, $position);
    }

    public function render(): View
    {
        return view('livewire.admin.store-content', [
            'images' => GalleryImage::query()->orderBy('sort_order')->get(),
            'testimonials' => Testimonial::query()->orderBy('sort_order')->get(),
            'faqs' => Faq::query()->orderBy('sort_order')->get(),
            'maxImages' => GalleryImage::MAX_IMAGES,
        ]);
    }

    /** @param  class-string<Testimonial|Faq>  $model */
    private function saveRow(string $model, ?int $id, array $data): Testimonial|Faq
    {
        return $this->withStoreLock(function () use ($model, $id, $data): Testimonial|Faq {
            if ($id === null) {
                return $model::query()->create($data + ['sort_order' => SortOrder::next($model)]);
            }

            $row = $model::query()->findOrFail($id);
            $row->update($data);

            return $row;
        });
    }

    private function move(string $model, int $id, int $position): void
    {
        $this->withStoreLock(fn () => SortOrder::move($model::query()->orderBy('sort_order')->get(), $id, $position));
    }
}
