<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\StoreSetting;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Dipakai semua halaman katalog admin: hanya admin aktif yang sudah mengganti kata sandi
 * sementara yang boleh mengubah data, dan setiap perubahan dikunci lewat baris store_settings
 * agar aman saat dua admin bekerja bersamaan.
 */
trait LocksStore
{
    public function bootLocksStore(): void
    {
        $admin = auth('admin')->user();
        abort_unless($admin?->is_active && ! $admin->must_change_password, 403);
    }

    protected function withStoreLock(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            StoreSetting::query()->lockForUpdate()->findOrFail(StoreSetting::SINGLETON_ID);

            return $callback();
        });
    }
}
