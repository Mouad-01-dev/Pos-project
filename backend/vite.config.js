import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/welcome.css',
                '../frontend/js/app.js',
                '../frontend/js/guest/welcome.js',
            ],
            refresh: [
                'resources/views/**',
                '../frontend/js/**',
            ],
        }),
        tailwindcss(),
    ],
    server: {
        fs: {
            allow: ['..'],
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
