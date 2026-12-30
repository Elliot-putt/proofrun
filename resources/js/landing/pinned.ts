import type { InjectionKey, Ref } from 'vue';

export const pinnedKey: InjectionKey<Readonly<Ref<boolean>>> = Symbol('pinned');

export const pinnedQuery = '(min-width: 1024px) and (min-height: 640px) and (prefers-reduced-motion: no-preference)';
