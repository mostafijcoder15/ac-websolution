import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { initializeTheme } from './composables/useAppearance';
import { ZiggyVue } from 'ziggy-js';
import { Ziggy } from './ziggy';
import 'vue3-toastify/dist/index.css';
import { toast } from 'vue3-toastify';
import 'flatpickr/dist/flatpickr.css'
import "@zanmato/vue3-treeselect/dist/vue3-treeselect.min.css";


createInertiaApp({
    // Use page title only, fallback to 'Account' if no title is provided
    title: (title) => `Account | ${title}`,


    // Resolve Vue pages dynamically
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue')
        ),

    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // Register Inertia plugin
        app.use(plugin);

        // Register Ziggy for routing
        app.use(ZiggyVue, Ziggy as any);

        // Register toast globally
        app.config.globalProperties.$toast = toast;

        // Mount the Vue app
        app.mount(el);
    },

    progress: {
        color: '#4B5563', // Gray progress bar
    },
});

// Initialize light/dark mode on page load
initializeTheme();
