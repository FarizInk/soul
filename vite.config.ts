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
    // Set base to /build/ for production assets
    // base: '/build/',
});
