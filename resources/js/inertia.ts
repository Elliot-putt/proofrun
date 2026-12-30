import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';

const appName = import.meta.env.VITE_APP_NAME || 'Proofrun';

export const title = (page: string): string => (page ? `${appName} - ${page}` : appName);

export const resolve = (name: string) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue'));
