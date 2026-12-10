<?php

/*
 * Teks tombol penting yang bisa diubah pemilik toko (FR-74). Nilai di sini dipakai
 * bila admin mengosongkan isian. Ambil di view lewat $store->buttonLabel('kunci').
 */
return [

    'button_labels' => [
        'view_menu' => ['field' => 'Tombol lihat menu (beranda)', 'default' => 'Jelajahi Cemilan'],
        'contact_whatsapp' => ['field' => 'Tombol hubungi penjual', 'default' => 'Hubungi lewat WhatsApp'],
        'add_to_cart' => ['field' => 'Tombol tambah ke keranjang', 'default' => 'Tambah ke keranjang'],
        'order_whatsapp' => ['field' => 'Tombol kirim pesanan', 'default' => 'Pesan via WhatsApp'],
    ],

];
