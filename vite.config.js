import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/store.js', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    // Fonts must be files, not data: links, or the content security policy blocks them.
    build: { assetsInlineLimit: 0 },
    // An IPv6 address is not allowed in a content security policy, so use the IPv4 one.
    server: { host: '127.0.0.1', watch: { ignored: ['**/storage/framework/views/**'] } },
});
