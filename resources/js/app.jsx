import '../css/app.css';
import './bootstrap';

import { createRoot } from 'react-dom/client';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

const appName = import.meta.env.VITE_APP_NAME || 'BarberFlow';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);
        syncCsrfToken(props.initialPage?.props?.csrfToken);

        router.on('success', (event) => {
            syncCsrfToken(event.detail.page?.props?.csrfToken);
        });

        root.render(<App {...props} />);
    },
    progress: {
        color: '#C1121F', // Barber Red
        showSpinner: true,
    },
});

function syncCsrfToken(csrfToken) {
    if (!csrfToken) {
        return;
    }

    let meta = document.querySelector('meta[name="csrf-token"]');

    if (!meta) {
        meta = document.createElement('meta');
        meta.setAttribute('name', 'csrf-token');
        document.head.appendChild(meta);
    }

    meta.setAttribute('content', csrfToken);

    if (window.axios) {
        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
    }
}
