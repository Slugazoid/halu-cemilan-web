<?php

/*
 * Teks dan angka tetap pada Beranda sesuai desain Figma dosen.
 * Ubah di sini bila mitra sudah mengonfirmasi data aslinya; tidak perlu
 * menyentuh view. Angka "trust" di bawah berasal dari desain dan belum
 * dikonfirmasi mitra.
 */
return [
    'hero' => [
        'eyebrow' => 'TEMAN NGEMIL KAMU',
        'text' => 'Aneka cemilan pedas, gurih, dan renyah dari Bandung. Teman santai untuk setiap cerita dan suasana.',
        'note' => 'Buat santai, nugas, atau sekadar pengen kriuk.',
        // Tambah gambar lain di sini untuk mengaktifkan tombol geser hero.
        'slides' => [
            ['src' => 'halu/img/hero.webp', 'alt' => 'Aneka cemilan Halu dalam kemasan'],
        ],
    ],

    'ticker' => ['PEDAS', 'GURIH', 'KRIUK', 'CEMILAN BANDUNG'],

    'story' => [
        'text' => 'Halu Cemilan Instan adalah UMKM asal Bandung yang menghadirkan aneka cemilan kering dengan rasa khas: pedas, gurih, dan nagih. Teman santai untuk menemani waktu kamu kapan saja.',
    ],

    'trust' => [
        ['value' => '907', 'suffix' => 'rb+', 'label' => 'cemilan terjual di Tokopedia'],
        ['value' => '4,6', 'star' => true, 'label' => 'rating dari 21rb+ ulasan pelanggan'],
        ['value' => '100', 'suffix' => 'rb+', 'label' => 'Basreng Campur 1 kg terjual'],
        ['value' => '66', 'suffix' => 'rb+', 'label' => 'pengikut & live rutin di TikTok'],
    ],

    'marketplace' => [
        'direct' => 'Pilih cemilan dan variannya, lalu pesan langsung ke WhatsApp admin.',
        'shopee' => 'Belanja lewat marketplace favoritmu.',
        'tiktok' => 'Rating 4,7 dari 60,1 rb ulasan. Sering ada live jualan dan promo.',
        'tokopedia' => 'Rating 4,6 dari 21 rb ulasan, 907 rb+ produk terjual.',
    ],

    'shipping' => 'Kurir lokal untuk Bandung, ekspedisi ke luar kota.',
    'address_fallback' => 'Bandung, Jawa Barat — alamat lengkap dapur diisi admin.',
];
