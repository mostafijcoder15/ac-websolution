import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { initializeTheme } from './composables/useAppearance';
import { ZiggyVue } from 'ziggy-js';
import 'vue3-toastify/dist/index.css';
import { toast } from 'vue3-toastify';
import 'flatpickr/dist/flatpickr.css'
import "@zanmato/vue3-treeselect/dist/vue3-treeselect.min.css";
import { login } from '@/routes';

// Auth/public pages – skip auto-logout redirect here to avoid a loop
// (in this app the login page lives at "/")
const publicPages = ['/', '/register', '/forgot-password', '/reset-password'];

const isPublicPage = () =>
    publicPages.some((p) =>
        p === '/' ? window.location.pathname === '/' : window.location.pathname.startsWith(p),
    );

// ── Session expired / auto-logout handling ──────────────────────────────
// 419 = CSRF token mismatch (session expired), 401 = unauthenticated
router.on('invalid', (event) => {
    const status = event.detail?.response?.status;

    if (status === 419 || status === 401) {
        event.preventDefault();

        if (isPublicPage()) {
            return; // Already on an auth page – no redirect needed
        }

        toast.warning('Your session has expired. Please log in again.', { position: 'top-right' });

        // Hard redirect to login – clears the expired history stack (auto logout)
        window.location.replace(login.url() as string);
    }
});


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
        app.use(ZiggyVue);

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
