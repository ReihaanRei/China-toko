import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css','resources/js/app.jsx', 'resources/js/Pages/Home.jsx','resources/js/Pages/About.jsx','resources/js/Pages/Kontak.jsx',],
            refresh: true,
        }),
        react(),
    ],
});
