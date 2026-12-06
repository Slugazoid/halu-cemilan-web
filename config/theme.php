<?php

/*
 * Tema dinamis: warna dan font diambil dari store_settings lalu disuntikkan
 * sebagai CSS variables di layout (lihat StoreSetting::themeCss()).
 * Hanya font di daftar ini yang boleh dipilih admin.
 */
return [

    // Design system Halu (Figma): merah #A12620, kuning #F5BD3C, teks DM Sans.
    'default_primary' => '#A12620',
    'default_accent' => '#F5BD3C',
    'default_font' => 'DM Sans',

    // Font judul (tetap, tidak bisa diganti admin): dipakai lewat utilitas font-heading.
    'heading_font' => 'Fraunces',
    'heading_font_url' => 'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,700;1,9..144,600;1,9..144,700&display=swap',
    'heading_fallback_stack' => "Georgia, 'Times New Roman', serif",

    // Font sistem sebagai cadangan agar teks tetap terbaca saat font web belum termuat.
    'fallback_stack' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",

    // nama font => URL Google Fonts (null = font sistem, tanpa unduhan).
    'fonts' => [
        'Poppins' => 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
        'Nunito' => 'https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap',
        'Inter' => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
        'DM Sans' => 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap',
        'System' => null,
    ],

];
