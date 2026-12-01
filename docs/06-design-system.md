# Design System Storefront Halu

Dokumen ini merangkum perubahan komponen dasar storefront dan isi mockup
`halu_cemilan_instan_mockup.html` (sumber lokal: `D:\Download\halu_cemilan_instan_mockup.html`).
Mockup adalah prototipe HTML mandiri; aturan transaksi dan data contoh di dalamnya
belum terhubung ke backend.

## Ringkasan file yang berubah

Perubahan design-system terbaru mencakup file berikut:

| File | Ringkasan |
|---|---|
| `app/Http/Controllers/StorefrontController.php` | Memuat relasi kategori saat mengambil menu unggulan, agar kartu beranda dapat menampilkan nama kategori tanpa query tambahan per item. |
| `app/Models/StoreSetting.php` | Menggunakan warna merah dan kuning Halu sebagai acuan validasi/fallback tema toko. |
| `resources/css/app.css` | Menyediakan nilai fallback token warna brand dan menggunakan stack font Plus Jakarta Sans/Poppins. |
| `resources/views/components/store/button.blade.php` | Komponen tombol atau tautan dengan varian `primary`, `accent`, dan `outline`; target sentuh minimal 44 px. |
| `resources/views/components/store/dialog.blade.php` | Komponen dialog native dengan backdrop dan batas ukuran responsif. |
| `resources/views/components/store/input.blade.php` | Komponen input dasar dengan fokus terlihat dan tinggi minimum 44 px. |
| `resources/views/components/store/label.blade.php` | Komponen label form dengan gaya tipografi storefront. |
| `resources/views/components/store/price-badge.blade.php` | Badge harga lama tercoret dengan format Rupiah dan label aksesibel. |
| `resources/views/components/store/menu-card.blade.php` | Kartu katalog beraksen brand yang menampilkan kategori, nama, berat, deskripsi, harga, tautan detail, dan status “Habis”. |
| `resources/views/store/home.blade.php` | Perubahan akhir file pada commit terkait. Periksa dan hapus teks literal `--$_REQUEST` setelah `@endsection` sebelum storefront dirilis. |
| `docs/06-design-system.md` | Dokumentasi ringkasan komponen dan mockup ini. |

Komponen Blade dipanggil melalui `<x-store.button>`, `<x-store.dialog>`,
`<x-store.input>`, `<x-store.label>`, `<x-store.price-badge>`, dan
`<x-store.menu-card>`. Komponen dapat menerima atribut HTML tambahan; tombol
mendukung `type`, `href`, dan `variant`.

## Isi mockup

### Arah visual dan aksesibilitas

- Mobile-first, dirancang mulai dari lebar 360 px dan melebar ke grid responsif.
- Warna utama merah `#C8191B`, aksen kuning `#F6DC18`, teks gelap `#181818`,
  dan teks sekunder `#525252`; warna foreground tema disediakan terpisah.
- Plus Jakarta Sans digunakan untuk teks antarmuka, Poppins untuk tipografi display.
- Gaya datar dan bersudut siku, dengan kartu berbatas garis tanpa bayangan.
- Kontrol interaktif memiliki tinggi/ukuran sentuh minimal 44 px.
- Memiliki skip link, indikator fokus yang jelas, label form, nama aksesibel,
  pesan status `aria-live`, serta state aktif untuk navigasi dan pilihan.

### Navigasi dan enam tampilan

Header sticky menyediakan navigasi tab ke Beranda, Menu, Detail Menu, Keranjang,
Checkout, dan Terkirim. Perpindahan tampilan dilakukan di sisi klien, disertai
badge jumlah barang dan toast notifikasi.

1. **Beranda** — hero Halu dengan CTA ke katalog/keranjang, keunggulan produk,
   informasi jam operasional, pengiriman, dan WhatsApp.
2. **Menu** — pencarian langsung, filter kategori, grid produk, harga promo,
   dan aksi tambah ke keranjang atau lihat detail.
3. **Detail menu** — pemilih produk, varian rasa, level pedas, catatan pesanan,
   jumlah, serta CTA tambah ke keranjang.
4. **Keranjang** — daftar item, perubahan jumlah, penghapusan, subtotal,
   estimasi ongkir, total, dan informasi ambang gratis ongkir.
5. **Checkout** — data penerima, metode pengiriman dan pembayaran, validasi
   kolom wajib, serta ringkasan dan total pesanan.
6. **Terkirim** — konfirmasi, kode pesanan, data penerima, rincian item,
   metode pengiriman/pembayaran, subtotal, ongkir, dan total.

### Katalog contoh

| Produk | Kategori | Harga promo | Harga coret |
|---|---|---:|---:|
| Makaroni Pedas Daun Jeruk | Pedas | Rp 15.000 | Rp 19.000 |
| Basreng Renyah Chili Oil | Pedas | Rp 17.000 | Rp 21.000 |
| Seblak Instan Kuah Kencur | Kuah Instan | Rp 18.000 | Rp 22.000 |
| Cuanki Instan Kaldu Sapi | Kuah Instan | Rp 19.000 | Rp 23.000 |
| Keripik Kaca Cabai Rawit | Gurih | Rp 14.000 | Rp 18.000 |
| Paket Halu Ramean 3 Rasa | Paket Hemat | Rp 42.000 | Rp 52.000 |

Setiap produk contoh menyertakan deskripsi, berat, masa simpan, varian, dan
empat tingkat pedas (Level 0–3). Kategori katalog: Pedas, Gurih, Kuah Instan,
dan Paket Hemat.

### Aturan interaksi yang disimulasikan

- Filter kategori dan pencarian menyaring nama, deskripsi singkat, dan kategori.
- Item keranjang digabung jika produk, varian, level pedas, dan catatan sama.
- Ongkir Instan 2 Jam Rp 15.000; Reguler 1–2 Hari Rp 10.000; ambil di toko gratis.
- Gratis ongkir berlaku mulai subtotal Rp 75.000 atau jika memilih ambil di toko.
- Pembayaran contoh: QRIS, transfer bank, dan COD.
- Checkout memvalidasi nama, nomor WhatsApp, dan alamat. Setelah berhasil,
  mockup membuat kode pesanan lokal dan menampilkan halaman konfirmasi.

Data cart dan pelanggan awal, nominal ongkir, kode pesanan, serta proses checkout
di atas hanya contoh simulasi JavaScript; jangan dianggap sebagai data atau
perilaku produksi.