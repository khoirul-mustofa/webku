import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, h } from 'vue';

createInertiaApp({
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createSSRApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#4f46e5' },
});

// Metadata lengkap dirender server di root Blade; saat navigasi SPA cukup perbarui title.
router.on('navigate', (event) => {
    const title = event.detail.page.props.seo?.title;
    if (title) {
        document.title = title;
    }
});
