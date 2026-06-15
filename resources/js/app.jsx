import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

function syncDocumentLocale(locale) {
    const stored = window.localStorage.getItem('dirassa_locale');
    const current = stored || locale?.current || 'fr';

    document.documentElement.lang = current;
    document.documentElement.dir = current === 'ar' ? 'rtl' : 'ltr';
}

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.jsx`,
            import.meta.glob('./Pages/**/*.jsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        syncDocumentLocale(props.initialPage.props.locale);
        router.on('navigate', (event) => {
            syncDocumentLocale(event.detail.page.props.locale);
        });

        root.render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});
