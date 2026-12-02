# Kode promo — OP5 / CK6

Status: pengelolaan admin OP5 siap ditinjau. Integrasi pemakaian promo menunggu akun pelanggan dan autentikasi checkout sesuai FR-30. Jangan menambahkan alur checkout guest sebagai pengganti.

Bagian yang dapat dikerjakan sekarang: pengelolaan admin FR-84/85/88, perhitungan dan pengujian fungsi. Fungsi di bawah bersifat internal dan belum menjadi endpoint checkout publik. Nantinya pemanggil wajib menggunakan akun pelanggan terautentikasi; jangan mengambil identitas akun dari input pembeli.

- Pratinjau: `PromoCodeService::validate($code, $subtotal, $phone)` mengembalikan `valid`, `promo_code_id`, `discount`, `reason`. Tidak menghabiskan kuota.
- Subtotal sudah setelah diskon menu. Nomor WA dinormalisasi menjadi `628…`.
- Saat mencatat pesanan, panggil `applyToOrder($code, $order)` di dalam transaksi pembuatan pesanan. Jika `valid = false`, checkout harus membatalkan transaksi pesanan dan menampilkan `reason`.
- `applyToOrder` memeriksa ulang syarat saat itu, mengunci kode dan pesanan, menyimpan snapshot promo / total estimasi dan menaikkan `used_count`. Pemanggilan ulang untuk pesanan yang sama tidak menambah pemakaian.
- Batas per nomor memakai riwayat `orders.customer_phone`, termasuk pesanan batal. Pembatalan tidak mengembalikan kuota.
- Pelanggan baru mengikuti BR-44: akun tanpa pesanan pada `orders.customer_id`. Pemilik boleh menyiapkan kode khusus pelanggan baru sekarang. Penggunaannya tetap ditolak selama `features.customer_accounts` mati. Saat akun aktif, pratinjau harus menerima `customer:` dari akun yang masuk (bukan ID kiriman pembeli); `applyToOrder` memakai relasi akun pada pesanan. Guest tidak memenuhi syarat promo khusus akun baru.
- Kode yang sudah terpakai tidak boleh dihapus atau diganti; nonaktifkan kode bila tidak dipakai lagi. Kuota masih bisa ditambah.
- Halaman checkout dan pesan WhatsApp tetap menjadi integrasi CK6 / FR-87. OP5 menyediakan admin dan fungsi perhitungannya.
