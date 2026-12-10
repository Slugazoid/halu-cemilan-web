# Kode promo — OP5 / CK6

OP5 menyediakan pengelolaan admin FR-84/85/88, perhitungan dan pengujian fungsi. Fungsi di bawah bersifat internal dan belum menjadi endpoint checkout publik. Integrasi checkout tanpa akun menjadi bagian CK6, menggunakan subtotal setelah diskon menu dan nomor WhatsApp pembeli yang divalidasi di server.

- Pratinjau: `PromoCodeService::validate($code, $subtotal, $phone)` mengembalikan `valid`, `promo_code_id`, `discount`, `reason`. Tidak menghabiskan kuota.
- Subtotal sudah setelah diskon menu. Nomor WA dinormalisasi menjadi `628…`.
- Saat mencatat pesanan, panggil `applyToOrder($code, $order)` di dalam transaksi pembuatan pesanan. Jika `valid = false`, checkout harus membatalkan transaksi pesanan dan menampilkan `reason`.
- `applyToOrder` memeriksa ulang syarat saat itu, mengunci kode dan pesanan, menyimpan snapshot promo / total estimasi dan menaikkan `used_count`. Pemanggilan ulang untuk pesanan yang sama tidak menambah pemakaian.
- Batas per nomor memakai riwayat `orders.customer_phone`, termasuk pesanan batal. Pembatalan tidak mengembalikan kuota.
- Khusus pelanggan baru: sesuai keputusan checkout tanpa akun, nomor WhatsApp belum pernah memiliki pesanan tercatat pada `orders.customer_phone`, termasuk pesanan batal dan pesanan tanpa promo. Format `08…`, `628…`, dan `+628…` dinormalisasi menjadi nomor yang sama. Tidak memerlukan akun atau `features.customer_accounts`. Ini penyesuaian dari definisi berbasis akun pada BR-44 di PRD awal.
- Saat menyimpan pesanan checkout, simpan `customer_phone` dalam format `628…` dan `customer_id = null`. `applyToOrder` mengecualikan pesanan yang sedang diproses dari pemeriksaan riwayat, lalu memeriksa kembali nomor tersebut sebelum menerapkan promo.
- Kode yang sudah terpakai tidak boleh dihapus atau diganti; nonaktifkan kode bila tidak dipakai lagi. Kuota masih bisa ditambah.
- Halaman checkout dan pesan WhatsApp tetap menjadi integrasi CK6 / FR-87. OP5 menyediakan admin dan fungsi perhitungannya.
