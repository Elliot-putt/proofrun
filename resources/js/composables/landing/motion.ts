import { useIntersectionObserver } from '@vueuse/core';
import { onMounted, type Ref } from 'vue';

export const prefersReducedMotion = (): boolean => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function useOnceInView(target: Ref<HTMLElement | null>, options: { rewind: () => void; play: () => void; threshold?: number }): void {
    onMounted(() => {
        const element = target.value;

        if (!element || prefersReducedMotion() || element.getBoundingClientRect().bottom < 0) {
            return;
        }

        options.rewind();

        const { stop } = useIntersectionObserver(
            element,
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    stop();
                    options.play();
                }
            },
            { threshold: options.threshold ?? 0.5 },
        );
    });
}
