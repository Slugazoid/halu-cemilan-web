import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Font toko dimuat dinamis dari pengaturan toko (lihat config/theme.php),
// jadi tidak ada font yang dibundel di sini.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/store-halu.css', 'resources/js/app.js', 'resources/js/store.js', 'resources/js/halu.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
