<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Urutan manual hasil seret-dan-lepas (FR-44). */
final class SortOrder
{
    /**
     * Pindahkan baris `$id` ke indeks `$target` lalu beri nomor urut 1, 2, 3, ... ke semua baris.
     * Hanya baris yang nomornya berubah yang disimpan. ID yang tidak ada diabaikan.
     *
     * @param  Collection<int, Model>  $rows  dalam urutan tampil saat ini
     */
    public static function move(Collection $rows, int $id, int $target): void
    {
        $moved = $rows->firstWhere('id', $id);

        if ($moved === null) {
            return;
        }

        $ordered = $rows->reject(fn (Model $row): bool => $row->id === $id)->values();
        $ordered->splice(max(0, min($target, $ordered->count())), 0, [$moved]);

        foreach ($ordered->values() as $index => $row) {
            if ($row->sort_order !== $index + 1) {
                $row->update(['sort_order' => $index + 1]);
            }
        }
    }

    /** Nomor urut untuk baris baru: paling belakang. */
    public static function next(string $model): int
    {
        return (int) $model::query()->max('sort_order') + 1;
    }
}
