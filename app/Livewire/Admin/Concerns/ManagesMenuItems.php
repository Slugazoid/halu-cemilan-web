<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\MenuItem;
use Illuminate\Validation\ValidationException;

/**
 * Aksi cepat menu yang dipakai bersama halaman Daftar dan Detail menu:
 * tandai unggulan, Tersedia/Habis, Tampil/Sembunyi, dan arsipkan.
 */
trait ManagesMenuItems
{
    use LocksStore;

    /** Tandai/lepas menu unggulan (FR-15, maks. 8). */
    public function toggleFeatured(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $item = MenuItem::query()->findOrFail($id);

            if (! $item->is_featured && MenuItem::query()->where('is_featured', true)->count() >= MenuItem::MAX_FEATURED) {
                throw ValidationException::withMessages(['featured' => 'Maksimal delapan menu unggulan. Lepas salah satu dulu.']);
            }

            $item->update(['is_featured' => ! $item->is_featured]);
        });
    }

    /** Tersedia ⇄ Habis. Menu Habis tetap tampil di situs, tapi tidak bisa dipesan (BR-05). */
    public function toggleAvailability(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $item = MenuItem::query()->findOrFail($id);
            $item->update(['is_available' => ! $item->is_available]);
        });
    }

    /** Tampil ⇄ Tersembunyi di situs. */
    public function toggleVisibility(int $id): void
    {
        $this->withStoreLock(function () use ($id): void {
            $item = MenuItem::query()->findOrFail($id);
            $item->update(['is_visible' => ! $item->is_visible]);
        });
    }

    /** Arsipkan = soft delete (BR-07); riwayat pesanan tetap utuh. */
    public function archiveItem(int $id): void
    {
        $this->withStoreLock(fn () => MenuItem::query()->findOrFail($id)->delete());

        session()->flash('status', 'Menu diarsipkan.');
        $this->afterArchive();
    }

    /** Dipanggil setelah menu diarsipkan; halaman yang memakai trait ini boleh menimpanya. */
    protected function afterArchive(): void {}
}
