<?php

/*
 * Teks dan angka tetap pada Beranda sesuai desain Figma dosen.
 * Ubah di sini bila mitra sudah mengonfirmasi data aslinya; tidak perlu
 * menyentuh view. Angka "trust" di bawah berasal dari desain dan belum
 * dikonfirmasi mitra.
 */
return [
    'hero' => [
        // Tiga slide hero sesuai situs acuan dosen. Gambar ada di public/halu/img.
        // `to` tombol: catalog | bundling | promo | whatsapp | kontak | category:<nama kategori>
        // Slide pertama memakai label tombol "Lihat menu" dari Pengaturan toko bila `label` kosong.
        'slides' => [
            [
                'src' => 'halu/img/hero.webp',
                'alt' => 'Aneka cemilan Halu dalam kemasan di keranjang piknik',
                'eyebrow' => 'TEMAN NGEMIL KAMU',
                'title' => 'Ngemil dulu,',
                'em' => 'baru lanjut!',
                'text' => 'Aneka cemilan pedas, gurih, dan renyah dari Bandung. Teman santai untuk setiap cerita dan suasana.',
                'note' => 'Buat santai, nugas, atau sekadar pengen kriuk.',
                'primary' => ['label' => null, 'to' => 'catalog'],
                'secondary' => ['label' => 'Lihat Paket Hemat', 'to' => 'bundling'],
            ],
            [
                'src' => 'halu/img/bundle-wide.webp',
                'alt' => 'Paket bundling berisi beberapa cemilan Halu',
                'eyebrow' => 'PAKET BUNDLING',
                'title' => 'Satu paket,',
                'em' => 'banyak rasa!',
                'text' => 'Makaroni, basreng, sosis, sampai usus dalam satu paket. Mulai Rp21.999 untuk 3 rasa.',
                'note' => 'Pas buat rame-rame, arisan, atau stok di rumah.',
                'primary' => ['label' => 'Lihat Paket Bundling', 'to' => 'bundling'],
                'secondary' => ['label' => 'Semua Produk', 'to' => 'catalog'],
            ],
            [
                'src' => 'halu/img/basreng.webp',
                'alt' => 'Basreng daun jeruk dalam mangkuk',
                'eyebrow' => 'KILOAN BUAT STOK',
                'title' => 'Sekilo basreng,',
                'em' => 'dua rasa!',
                'text' => 'Basreng campur 1 kg: pilih pedas, original, atau campur keduanya.',
                'note' => 'Dari dapur Halu di Bandung.',
                'primary' => ['label' => 'Pilih Varian', 'to' => 'category:Basreng'],
                'secondary' => ['label' => 'Tanya Admin', 'to' => 'whatsapp'],
            ],
        ],
    ],

    'ticker' => ['PEDAS', 'GURIH', 'KRIUK', 'CEMILAN BANDUNG'],

    'story' => [
        'text' => 'Halu Cemilan Instan adalah UMKM asal Bandung yang menghadirkan aneka cemilan kering dengan rasa khas: pedas, gurih, dan nagih. Teman santai untuk menemani waktu kamu kapan saja.',
    ],

    'trust' => [
        ['value' => '907', 'suffix' => 'rb+', 'label' => 'cemilan terjual di Tokopedia'],
        ['value' => '4,6', 'star' => true, 'label' => 'rating dari 21rb+ ulasan pembeli'],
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
