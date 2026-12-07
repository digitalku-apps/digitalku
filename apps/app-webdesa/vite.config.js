import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    // Resolve core's JS dependencies (Tiptap, Chart.js) from this app's node_modules,
    // also when vendor/digitalku-apps/core is a symlink to the monorepo.
    resolve: {
        preserveSymlinks: true,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
