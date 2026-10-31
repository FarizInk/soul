import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    // Vite 8 transforms .tsx natively via Oxc. React TSX (Excalidraw) lives
    // alongside Vue, so pin the JSX runtime to React's automatic runtime.
    oxc: {
        jsx: {
            runtime: 'automatic',
            importSource: 'react',
        },
    },
    optimizeDeps: {
        include: ['react', 'react-dom', 'react-dom/client', 'react/jsx-runtime'],
    },
    plugins: [
        laravel({
            input: ['resources/js/app.ts', 'resources/js/excalidraw.ts'],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
            // Explicitly set build directory for production
            buildDirectory: 'build',
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
            command: "./mayo artisan wayfinder:generate --with-form",
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        dedupe: ['react', 'react-dom', 'react-dom/client'],
    },
    server: {
        host: '0.0.0.0',
        port: 5172,
        strictPort: true,
        hmr: {
            protocol: 'ws',
            host: 'localhost',
        },
    },
    build: {
        // Group per-icon lucide chunks and Reka UI primitives into single
        // shared chunks. Default Vite splitting emits one chunk per icon
        // (e.g. _pin, _folder, _check, _trash-2…), which inflates the
        // modulepreload <Link> header on chunk-heavy pages past nginx's
        // proxy_buffer_size (4k) → 502 "upstream sent too big header".
        // Consolidating them cuts preload count and request waterfall
        // while keeping shared-chunk caching benefits.
        rolldownOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/@lucide/vue')) {
                        return 'lucide';
                    }
                    if (id.includes('node_modules/reka-ui')) {
                        return 'reka-ui';
                    }
                },
            },
        },
    },
    // Set base to /build/ for production assets
    // base: '/build/',
});
