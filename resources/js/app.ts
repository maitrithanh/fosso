import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import AppLayout from './layouts/AppLayout.vue';
import { appName } from './lib/app';

const pages = import.meta.glob<{ default: DefineComponent }>('./pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} – ${appName}` : appName),
    resolve: async (name) => {
        const page = (await pages[`./pages/${name}.vue`]()).default;
        if (/^(account|admin)\//.test(name)) page.layout ??= AppLayout;
        return page;
    },
    progress: { color: '#b71724' },
});
