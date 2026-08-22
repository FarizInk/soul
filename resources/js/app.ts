import type { VisitOptions } from '@inertiajs/core';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '@fontsource-variable/inter';
import '@fontsource-variable/inter-tight';
import '@fontsource-variable/jetbrains-mono';
import '@fontsource-variable/fraunces';
import '@fontsource-variable/fraunces/full-italic.css';
import '../css/app.css';
import '../css/motion.css';
import FlashMessage from './components/FlashMessage.vue';
import { initializePerformanceMode } from './composables/usePerformanceMode';
import { motionAllowed } from './lib/motion';

// App name that can be updated at runtime
let appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // Update appName from shared prop (runtime, from config('app.name'))
        const runtimeAppName = (props.initialPage.props as any).name;
        if (runtimeAppName) {
            appName = runtimeAppName;
            // Update document.title immediately
            document.title = appName;
        }

        createApp({
            render: () => [h(App, props), h(FlashMessage)],
        })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#3e6b8c',
    },
    defaults: {
        visitOptions: (_href: string, options: VisitOptions) => {
            const isPartialReload =
                (options.only?.length ?? 0) > 0 ||
                (options.except?.length ?? 0) > 0 ||
                (options.reset?.length ?? 0) > 0;
            return {
                ...options,
                viewTransition: isPartialReload ? false : motionAllowed(),
            };
        },
    },
});

// Apply performance mode on page load...
initializePerformanceMode();
