<script setup lang="ts">
import { pinnedKey } from '@/landing/pinned';
import { clamp, ease } from '@/utils/easing';
import { useEventListener } from '@vueuse/core';
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{ hold: number; first?: boolean; last?: boolean; anchor?: string; settle?: number; tone?: string }>();
const emit = defineEmits<{ progress: [value: number] }>();

const overlap = 0.4;
const pinned = inject(pinnedKey, ref(false));
const track = ref<HTMLElement | null>(null);
const stage = ref<HTMLElement | null>(null);
const progress = ref(1);
const enter = ref(1);
const exit = ref(0);
let frame = 0;

const measure = () => {
    const height = stage.value!.offsetHeight;
    const travel = track.value!.offsetHeight - height;
    const transition = height * overlap;
    const lead = props.first ? 0 : transition * 0.8;
    const range = Math.max(1, travel - lead - (props.last ? 0 : transition));

    return { travel, transition, lead, range };
};

const update = () => {
    frame = 0;

    if (!pinned.value || !track.value || !stage.value) {
        progress.value = 1;
        enter.value = 1;
        exit.value = 0;

        return;
    }

    const { travel, transition, lead, range } = measure();
    const scrolled = -track.value.getBoundingClientRect().top;
    enter.value = props.first ? 1 : clamp(scrolled / transition);
    exit.value = props.last ? 0 : clamp((scrolled - (travel - transition)) / transition);
    progress.value = clamp((scrolled - lead) / range);
};

const schedule = () => {
    frame ||= requestAnimationFrame(update);
};

const seek = (target: number) => {
    if (!pinned.value || !track.value) {
        return;
    }

    const { lead, range } = measure();
    const top = track.value.getBoundingClientRect().top + window.scrollY;
    window.scrollTo({ top: top + Math.max(props.first ? 0 : lead * 1.25, lead + target * range) });
};

const reveal = () => {
    requestAnimationFrame(() => {
        if (enter.value < 1) {
            seek(props.settle ?? 0);
        } else if (exit.value > 0) {
            seek(props.settle ?? 1);
        } else if (props.settle !== undefined && Math.abs(progress.value - props.settle) > 0.3) {
            seek(props.settle);
        }
    });
};

const stageStyle = computed(() => {
    if (!pinned.value) {
        return {};
    }

    const opacity = ease((enter.value - 0.35) / 0.65);

    return { opacity, pointerEvents: opacity > 0.5 && exit.value < 0.5 ? undefined : ('none' as const) };
});

const bodyStyle = computed(() => {
    if (!pinned.value || (enter.value === 1 && exit.value === 0)) {
        return {};
    }

    return {
        opacity: 1 - ease(exit.value / 0.65),
        transform: `translateY(${(1 - enter.value) * 70 - exit.value * 70}px) scale(${1 - exit.value * 0.04})`,
    };
});

useEventListener('scroll', schedule, { passive: true });
useEventListener('resize', schedule, { passive: true });
watch(pinned, () => nextTick(update));
watch(progress, (value) => emit('progress', value));
onMounted(update);
onBeforeUnmount(() => cancelAnimationFrame(frame));
</script>

<template>
    <div
        ref="track"
        class="pin"
        :class="{ 'pin-first': first }"
        :style="{ '--scroll': `${hold + (first ? 0 : overlap * 100) + (last ? 0 : overlap * 100)}dvh` }"
    >
        <span v-if="anchor" :id="anchor" class="pin-anchor"></span>
        <div ref="stage" class="pin-stage" :class="tone" :style="stageStyle" @focusin="reveal">
            <div class="pin-body" :style="bodyStyle">
                <slot :progress="progress" :pinned="pinned" :seek="seek" />
            </div>
        </div>
    </div>
</template>
