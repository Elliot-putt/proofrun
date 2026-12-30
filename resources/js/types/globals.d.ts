import type { Config, route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

declare module 'vue' {
    interface ComponentCustomProperties {
        route: typeof routeFn;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            appName: string;
            auth: { user: App.Data.UserData | null };
            csrf_token: string;
            flash: { status: string | null; error: string | null };
            githubLogin: boolean;
            sidebar: App.Data.Dashboard.SidebarData | null;
            ziggy: Config & { location: string };
        };
    }
}
