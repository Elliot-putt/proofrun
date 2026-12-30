import type { InjectionKey, Ref } from 'vue';

export const pinnedKey: InjectionKey<Readonly<Ref<boolean>>> = Symbol('pinned');

export const pinnedQuery = '(min-width: 1024px) and (min-height: 640px) and (prefers-reduced-motion: no-preference)';

export const clamp = (value: number): number => Math.max(0, Math.min(1, value));

export const ease = (value: number): number => {
    const x = clamp(value);

    return x * x * (3 - 2 * x);
};

export const span = (value: number, from: number, to: number): number => ease((value - from) / (to - from));
