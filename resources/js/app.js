import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import 'primeicons/primeicons.css';

import ConfirmationService from 'primevue/confirmationservice';
import ConfirmDialog from 'primevue/confirmdialog';
import ToastService from 'primevue/toastservice';
import Toast from 'primevue/toast';
import Tooltip from 'primevue/tooltip'; 

// ✅ PASO 1: IMPORTAR LA LIBRERÍA DE GRÁFICOS (Esto es lo que faltaba)
import VueApexCharts from "vue3-apexcharts"; 

const appName = import.meta.env.VITE_APP_NAME || 'ERP Teknobyte';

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
                theme: {
                    preset: Aura,
                },
            })
            .use(ConfirmationService)
            .use(ToastService)
            // ✅ PASO 2: USAR LA LIBRERÍA (Ya lo tenías, pero ahora sí tiene la importación arriba)
            .use(VueApexCharts)
            .component('ConfirmDialog', ConfirmDialog)
            .directive('tooltip', Tooltip) 
            .component('Toast', Toast)
            .mount(el);
    },

    progress: {
        color: '#3b82f6',
    },
});

// Configuración de Laravel Echo
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    forceTLS: false, // 🛠️ Cambiado a false para evitar errores de SSL en local (http)
    disableStats: true,
});