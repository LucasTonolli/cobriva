import { createInertiaApp } from '@inertiajs/vue3';
import PrimeVue from 'primevue/config';
import ConfirmationService from 'primevue/confirmationservice';
import ToastService from 'primevue/toastservice';
import Tooltip from 'primevue/tooltip';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { ptBR } from '@/theme/locale';
import { CobrivaPreset } from '@/theme/preset';

const appName = import.meta.env.VITE_APP_NAME || 'Cobriva';

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    layout: (name) => {
        if (name.startsWith('auth/')) {
            return AuthLayout;
        }

        return name.startsWith('public/') ? PublicLayout : AppLayout;
    },
    withApp: (app) => {
        app.use(PrimeVue, {
            license: import.meta.env.VITE_PRIMEUI_LICENSE,
            locale: ptBR,
            theme: {
                preset: CobrivaPreset,
                options: {
                    darkModeSelector: 'none',
                },
            },
        });
        app.use(ToastService);
        app.use(ConfirmationService);
        app.directive('tooltip', Tooltip);
    },
    progress: {
        color: '#0F766E',
    },
});
