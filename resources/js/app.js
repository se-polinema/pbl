import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import ConfirmHost from './Components/ui/ConfirmHost.vue';
import Toaster from './Components/ui/Toaster.vue';

const appName = import.meta.env.VITE_APP_NAME || 'PBL Polinema';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // The hosts of useToast() and useConfirm().
        return createApp({ render: () => [h(App, props), h(Toaster), h(ConfirmHost)] })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: 'rgb(var(--color-accent))',
    },
});
