import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/site.js',
                // Home page design directions (local previews, /_onizleme/ana-sayfa/{a,b,c,d}).
                'resources/css/onizleme/ana-sayfa-a.css',
                'resources/css/onizleme/ana-sayfa-b.css',
                'resources/css/onizleme/ana-sayfa-c.css',
                'resources/css/onizleme/ana-sayfa-d.css',
            ],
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
