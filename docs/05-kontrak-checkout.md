# Kontrak checkout

Tambahan kolom pada tabel `orders`:

- `status`: `dipesan`, `diproses`, `dikirim`, `selesai`, `batal`; default `dipesan`.
- `status_changed_at`: waktu perubahan status terakhir; `null` sebelum ada perubahan.

`order_items` memakai kolom yang sudah tersedia, tanpa tambahan kolom
## Alur pesan tanpa akun (final)

Tiga langkah mengikuti Figma: `/keranjang` (Detail pesanan) → `/checkout` (Alamat kirim) → `/terkirim/{kode}` (Pesanan siap).
Kode promo (`localStorage` kunci `halu_promo_code`) dipilih di langkah 1 atau dari halaman Promo, dan dihapus setelah pesanan dibuat.

Keranjang ada di browser (`localStorage` kunci `halu_cart`, versi 1, kedaluwarsa 7 hari, jumlah per item maksimal 99).
Harga di browser hanya tampilan; server selalu menghitung ulang harga, berat, ketersediaan, dan promo.

| Method & path | Fungsi |
|---|---|
| `GET /api/menu/{id}` | Varian & harga terkini satu menu untuk dialog varian/detail: `category`, `description`, `photo_url`, `photo_alt`, `base_price`, `unit_price`, `badge` dan `promo_ends_at` (null bila tanpa promo), `option_groups` (404 jika disembunyikan/habis) |
| `POST /checkout/tinjau` | Hitung ulang keranjang + promo tanpa menyimpan. Mengembalikan `gross_subtotal`, `product_discount`, `subtotal`, `promo` (`valid`, `discount`, `reason`, `pending`, `shortfall`), `total_estimate`. Tanpa `customer_phone`, promo hanya dicek aturan umumnya (`pending: true`); batas per nomor WhatsApp dicek saat pesanan dibuat. `shortfall` = kurang belanja berapa untuk minimal belanja |
| `POST /checkout` | Buat pesanan `HLU-YYMMDD-0001`, `HLU-YYMMDD-0002`, … (nomor urut per hari, dibuat server saat submit; pesanan lama `HC-xxxx` tetap valid) |
| `GET /terkirim/{kode}` | Halaman "Pesanan siap" (URL bertanda tangan, tidak bisa ditebak) |

`POST /checkout` menerima `items[]` (`menu_id`, `quantity`, `notes`, `expected_price`, `options[]`), `customer_name`,
`customer_phone`, `address` (`province_code`…`village_code`, `manual_village_name`, `postal_code`, `street_address`, `landmark`, serta `latitude` + `longitude` opsional dari "Pilih dari peta", harus berpasangan dan di wilayah Indonesia; disimpan di `address_snapshot` dan dikirim ke admin sebagai tautan Google Maps di pesan WhatsApp),
`notes`, `promo_code`, `idempotency_key` (UUID), `source`, `accept_changes`.

Respons: `201` pesanan baru, `200` kunci idempotensi sama (pesanan yang sama), keduanya berisi `order_code`, `whatsapp_url`, `sent_url`.
`409` dengan `error_code: changes_require_approval` bila menu/harga/promo berubah; berisi `changes` dan `review`. Pembeli menyetujui
lalu kirim ulang dengan `accept_changes: true`. `422` bila validasi gagal atau semua menu sudah tidak tersedia.
