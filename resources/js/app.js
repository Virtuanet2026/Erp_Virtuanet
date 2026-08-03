import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import primevueEs from './locales/primevue-es';
import 'primeicons/primeicons.css';

import ConfirmationService from 'primevue/confirmationservice';
import ConfirmDialog from 'primevue/confirmdialog';
import ToastService from 'primevue/toastservice';
import Toast from 'primevue/toast';
import Tooltip from 'primevue/tooltip';

const appName = import.meta.env.VITE_APP_NAME || 'FreshMarket';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,

    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),

    setup({ el, App, props, plugin }) {
        const vueApp = createApp({
            render: () => h(App, props),
        });

        vueApp
            .use(plugin)
            .use(ZiggyVue)
            .use(PrimeVue, {
                locale: primevueEs,
                theme: {
                    preset: Aura,
                    options: {
                        darkModeSelector: '.dark',
                    },
                },
            })
            .use(ConfirmationService)
            .use(ToastService)
            .component('ConfirmDialog', ConfirmDialog)
            .component('Toast', Toast)
            .directive('tooltip', Tooltip)
            .mount(el);
    },

    progress: {
        color: '#3b82f6',
    },
});

// Configuración de Laravel Echo para notificaciones en tiempo real.
// Se carga de forma diferida para no incluir pusher-js en el bundle
// principal cuando el broadcasting no está configurado.
if (import.meta.env.VITE_PUSHER_APP_KEY) {
    Promise.all([
        import('laravel-echo'),
        import('pusher-js'),
    ]).then(([{ default: Echo }, { default: Pusher }]) => {
        window.Pusher = Pusher;

        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: import.meta.env.VITE_PUSHER_APP_KEY,
            cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
            forceTLS: true
        });
    });
}
