# Kontrak checkout

Tambahan kolom pada tabel `orders`:

- `status`: `dipesan`, `diproses`, `dikirim`, `selesai`, `batal`; default `dipesan`.
- `status_changed_at`: waktu perubahan status terakhir; `null` sebelum ada perubahan.

`order_items` memakai kolom yang sudah tersedia, tanpa tambahan kolom