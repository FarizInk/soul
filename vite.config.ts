import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig, type Plugin } from 'vite';
import { transformWithEsbuild } from 'vite';

// Custom plugin to handle React TSX files alongside Vue
function reactTsxCli(): Plugin {
    return {
        name: 'react-tsx',
        async transform(code, id) {
            if (!id.match(/\.tsx$/)) return null;
            const result = await transformWithEsbuild(code, id, {
                loader: 'tsx',
                jsx: 'automatic',
                jsxImportSource: 'react',
            });
            return { code: result.code, map: result.map };
        },
    };
}

export default defineConfig({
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
        reactTsxCli(),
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
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/lucide-vue-next')) {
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
