import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { renderToString } from '@vue/server-renderer';
import { createSSRApp, h } from 'vue';
import { route as ziggyRoute, ZiggyVue, type Config } from 'ziggy-js';
import { resolve, title } from './inertia';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title,
        resolve,
        setup({ App, props, plugin }) {
            const shared = page.props.ziggy as Config & { location: string };
            const ziggy = { ...shared, location: new URL(shared.location) };

            Object.assign(globalThis, {
                Ziggy: ziggy,
                route: (name: string, params?: any, absolute?: boolean) => ziggyRoute(name, params, absolute, ziggy as any),
            });

            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue, ziggy as any);
        },
    }),
);
