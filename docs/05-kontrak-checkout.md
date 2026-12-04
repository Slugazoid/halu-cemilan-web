# Kontrak checkout

Tambahan kolom pada tabel `orders`:

- `status`: `dipesan`, `diproses`, `dikirim`, `selesai`, `batal`; default `dipesan`.
- `status_changed_at`: waktu perubahan status terakhir; `null` sebelum ada perubahan.

`order_items` memakai kolom yang sudah tersedia, tanpa tambahan kolom

## Kontrak keranjang di browser

Key `localStorage`: `halu_cart`. Tombol **Checkout** menuju `/checkout`.
Format berikut disepakati dengan Adriann:

```json
{
  "version": 1,
  "expires_at": 1796617384000,
  "items": [
    {
      "menu_id": 1,
      "name": "Usus Ayam Crispy",
      "slug": "usus-ayam-crispy",
      "photo_url": "/storage/menus/usus.webp",
      "unit_price": 18000,
      "weight_grams": 250,
      "options": [
        {
          "group_id": 1,
          "group_name": "Level Pedas",
          "option_id": 3,
          "name": "Level 3",
          "extra_price": 0,
          "extra_weight_grams": 0
        }
      ],
      "notes": "bumbu dipisah",
      "quantity": 2
    }
  ]
}
```

- `expires_at` adalah waktu kedaluwarsa dalam epoch milidetik; atur ulang ke
  waktu perubahan + 7 hari setiap keranjang berubah (BR-09).
- Kunci penggabungan item: `menu_id` + daftar `option_id` terurut + `notes`
  setelah di-trim. Catatan kosong (`""`) sama dengan `null`. Item yang kuncinya
  sama digabung; jika berbeda, tetap menjadi baris terpisah (BR-08).
- `quantity` 1–99 per item; `notes` maksimal 100 karakter. Satu opsi dipilih
  untuk setiap grup; grup wajib harus terisi (BR-06).
- `name`, `slug`, `photo_url`, `unit_price`, `extra_price`, `weight_grams`,
  nama grup/opsi, dan `extra_weight_grams` hanya untuk tampilan. Server tidak
  mempercayai nilai harga/berat/ketersediaan dari localStorage; server memuat
  ulang menu dan opsi berdasarkan `menu_id`/`option_id`, lalu menghitung harga,
  diskon, berat, dan ketersediaan (BR-25, BR-39). Keranjang dikosongkan setelah
  pesanan berhasil disimpan.
- Sinkronisasi keranjang perangkat ke akun mengikuti BR-10/FR-23:
  **PERLU DISEPAKATI**.
- Perilaku saat penggabungan membuat `quantity` melebihi 99:
  **PERLU DISEPAKATI**.

## Request dan response checkout

Form mengirim `address_id`, `notes` (catatan umum, maksimal 200 karakter),
`promo_code` (opsional), `idempotency_key` (UUID), `source` (nilai `?ref=` atau
`null`), dan `items`. Jangan mengirim pilihan waktu antar (BR-02). Server harus
memvalidasi ulang menu, opsi, harga/diskon, berat, dan promo sebelum menyimpan
pesanan (BR-25).

Contoh body request (bentuk endpoint dan struktur wire item:
**PERLU DISEPAKATI**):

```json
{
  "address_id": 7,
  "notes": "Tolong hubungi sebelum paket dikirim.",
  "promo_code": "HEMAT5",
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "source": "ig",
  "items": [
    {
      "menu_id": 1,
      "options": [
        {
          "group_id": 1,
          "option_id": 3
        }
      ],
      "quantity": 2,
      "notes": "bumbu dipisah"
    }
  ]
}
```

Contoh response sukses, setelah validasi dan penyimpanan pesanan. Bentuk
response dan nama field API: **PERLU DISEPAKATI**.

```json
{
  "order_code": "HC-0001",
  "whatsapp_url": "https://wa.me/<nomor_toko_628...>?text=<encodeURIComponent(pesan)>"
}
```

Jika menu berubah menjadi Habis/tersembunyi, harga atau diskon berubah, atau
kode promo tidak lagi berlaku, tampilkan perubahan/alasan dan minta pelanggan
menyetujui sebelum pesanan dilanjutkan (BR-25). Menu Habis/tersembunyi
dikeluarkan. Promo yang tidak berlaku dilepas dengan alasan; pelanggan dapat
melanjutkan tanpa kode promo (FR-86, UC-08). Contoh response konseptual saat
perlu persetujuan:

```json
{
  "error_code": "PERLU DISEPAKATI",
  "message": "Ada perubahan pada menu atau kode promo.",
  "changes": [
    {
      "menu_id": 1,
      "message": "Harga terbaru Rp 19.000; mohon tinjau total baru."
    }
  ],
  "promo_code": null,
  "promo_reason": "Kuota habis; kode promo dilepas."
}
```

Format/nilai `error_code`, status HTTP, bentuk response, dan mekanisme persetujuan
perubahan tidak didefinisikan oleh PRD atau migration:
**PERLU DISEPAKATI**. Teks `PERLU DISEPAKATI` di contoh bukan kode galat
implementasi.

## Skema pesanan sesuai migration

Tipe di bawah menyalin tipe database dari migration; `NULL` menandakan kolom
nullable. Snapshot mempertahankan data pada saat pesanan dibuat (BR-24).

### `orders`

| Kolom | Tipe | Nullable | Keterangan |
|---|---|---:|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Tidak | Primary key. |
| `code` | VARCHAR(10) | Tidak | Kode pesanan unik, misalnya `HC-0001` (BR-22). |
| `customer_id` | BIGINT UNSIGNED | Ya | FK `customers.id`; menjadi `NULL` jika pelanggan dihapus. |
| `customer_name` | VARCHAR(50) | Tidak | Snapshot nama pelanggan. |
| `customer_phone` | VARCHAR(15) | Tidak | Snapshot nomor pelanggan, format `628…`. |
| `address_snapshot` | JSON | Tidak | Snapshot alamat saat checkout (BR-24); bentuk JSON internal **PERLU DISEPAKATI**. |
| `notes` | VARCHAR(200) | Ya | Catatan umum checkout. |
| `subtotal` | INT UNSIGNED | Tidak | Subtotal sesudah diskon menu (BR-28). |
| `promo_code_id` | BIGINT UNSIGNED | Ya | FK `promo_codes.id`; menjadi `NULL` jika kode promo dihapus. |
| `promo_code` | VARCHAR(20) | Ya | Snapshot kode promo. |
| `promo_discount` | INT UNSIGNED | Tidak | Default `0`; nominal potongan promo. |
| `total_estimate` | INT UNSIGNED | Tidak | Total estimasi, bukan termasuk ongkir. |
| `total_weight_grams` | INT UNSIGNED | Tidak | Total berat dalam gram (BR-55). |
| `source` | VARCHAR(20) | Ya | Sumber kunjungan, misalnya `ig`, `qr`, `google` (FR-105). |
| `idempotency_key` | CHAR(36) | Tidak | Unik; kunci idempotensi (BR-26). |
| `created_at` | TIMESTAMP | Ya | Waktu dibuat. |
| `updated_at` | TIMESTAMP | Ya | Waktu diperbarui. |
| `status` | VARCHAR(20) | Tidak | Default `dipesan`; lima nilai status tercantum di bagian tambahan di atas. |
| `status_changed_at` | TIMESTAMP | Ya | Waktu perubahan status terakhir. |

### `order_items`

| Kolom | Tipe | Nullable | Keterangan |
|---|---|---:|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | Tidak | Primary key. |
| `order_id` | BIGINT UNSIGNED | Tidak | FK `orders.id`; item dihapus bersama pesanan. |
| `menu_item_id` | BIGINT UNSIGNED | Ya | FK `menu_items.id`; menjadi `NULL` jika menu dihapus. |
| `name` | VARCHAR(80) | Tidak | Snapshot nama menu. |
| `base_price` | INT UNSIGNED | Tidak | Harga normal saat dipesan. |
| `unit_price` | INT UNSIGNED | Tidak | Harga menu setelah diskon. |
| `discount_id` | BIGINT UNSIGNED | Ya | FK `discounts.id`; menjadi `NULL` jika diskon dihapus. |
| `options` | JSON | Ya | Snapshot varian yang dipilih. |
| `options_extra` | INT UNSIGNED | Tidak | Default `0`; tambahan harga varian. |
| `quantity` | TINYINT UNSIGNED | Tidak | Jumlah item; aturan bisnis 1–99 (BR-08). |
| `notes` | VARCHAR(100) | Ya | Catatan item. |
| `line_total` | INT UNSIGNED | Tidak | `(unit_price + options_extra) × quantity`. |
| `weight_grams` | INT UNSIGNED | Tidak | Berat total item dalam gram. |
| `created_at` | TIMESTAMP | Ya | Waktu dibuat. |
| `updated_at` | TIMESTAMP | Ya | Waktu diperbarui. |

Migration menambahkan index `orders.created_at`, `(customer_id, created_at)`,
`(promo_code_id, customer_id)`, `(promo_code_id, customer_phone)`, serta
`(status, created_at)`. Foreign key `order_items.order_id` memakai
`ON DELETE CASCADE`; `menu_item_id` dan `discount_id` memakai
`ON DELETE SET NULL`.

**Perbedaan sumber dokumen:**

- Bagian 9 PRD menyebut pesanan disimpan “tanpa status”; migration tim
  menambahkan status `dipesan`, `diproses`, `dikirim`, `selesai`, `batal`.
- PRD menulis `orders.id` sebagai `VARCHAR(12) AUTO_INCREMENT`; migration
  menetapkannya `BIGINT UNSIGNED AUTO_INCREMENT`, yang berlaku untuk skema
  aplikasi dan cocok dengan `order_items.order_id`.

Bagian skema ini disepakati dengan Naufal.

## Format pesan WhatsApp

Contoh pesan final mengikuti bagian 9 PRD; harga item memakai harga setelah
diskon menu:

```text
Halo Halu Cemilan Instan, saya mau pesan 🙏

Kode pesanan: HC-0001
Nama: Dimas
No HP: 6281234567890
Alamat: Jl. Melati No. 10, RT 02/RW 05, Kel. Sukamaju, Kec. Sukajadi, Kota Contoh 40100
Patokan: pagar hijau, sebelah masjid
Peta: https://maps.google.com/?q=-6.8850,107.6130
Total berat: 700 g

Pesanan:
1. Usus Ayam Crispy 250 g x2 (Level 3) - Rp 36.000
   Catatan: bumbu dipisah
2. Basreng Pedas 100 g x2 - Rp 10.000

Subtotal: Rp 46.000
Kode promo HEMAT5: -Rp 5.000
Total estimasi: Rp 41.000
(Ongkir ekspedisi & total akhir dikonfirmasi penjual)

Catatan: -
```

Nomor tujuan WhatsApp harus berformat `628…` tanpa tanda `+`. Encode isi pesan
dengan `encodeURIComponent`. Panjang pesan harus `< 2.000` karakter; bila
berpotensi melampaui batas, ringkas catatan per item dan tutup dengan tautan
detail pesanan (BR-31). Harga yang dicantumkan adalah harga setelah diskon,
tanpa harga normal; ongkir dan total akhir dikonfirmasi penjual di WhatsApp.

## Pemakai kontrak

| Pemakai | Bagian kontrak | Catatan |
|---|---|---|
| WEB8 (Adriann) | Keranjang localStorage, data checkout, dan pembentukan URL/pesan WhatsApp. | Format keranjang ditandai disepakati dengan Adriann; bentuk API response masih perlu disepakati. |
| OP1 (Naufal) | Kolom `orders`/`order_items`, snapshot pesanan, dan status pesanan. | Skema mengikuti migration; catatan perbedaan terhadap PRD ada di atas. |
| CK3–CK5 | Bagian yang digunakan setiap task dan pembagian antar-task. | **PERLU DISEPAKATI**; scope CK3, CK4, CK5 tidak dispesifikasikan dalam PRD atau repo yang diperiksa. |