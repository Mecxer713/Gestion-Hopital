/*! @author Mecxer Inc. | © 2026 Mecxer Inc. */
import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { createI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import 'dayjs/locale/fr';

// Pages et traductions des modules : un nouveau module est pris en compte sans toucher ce fichier.
const pages = { ...import.meta.glob('./Pages/**/*.vue'), ...import.meta.glob('../../modules/*/Pages/**/*.vue') };
const traductions = import.meta.glob('../../modules/*/lang/*.json', { eager: true, import: 'default' });

import { directivePeut } from './droits';
import fr from './locales/fr.json';
import en from './locales/en.json';

for (const [chemin, textes] of Object.entries(traductions)) {
    Object.assign((chemin.endsWith('/en.json') ? en : fr).nav.items, textes);
}

dayjs.locale(localStorage.getItem('locale') === 'en' ? 'en' : 'fr');

const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: localStorage.getItem('locale') || 'fr',
    fallbackLocale: 'en',
    messages: {
        fr,
        en
    }
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            // « Patients/Index » est cherché dans le noyau, puis dans chaque module.
            Object.keys(pages).filter((chemin) => chemin.endsWith(`/Pages/${name}.vue`)),
            pages,
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(i18n)
            .directive('peut', directivePeut)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
