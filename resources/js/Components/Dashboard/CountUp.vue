<script setup lang="ts">
import { prefersReducedMotion } from '@/composables/landing/motion';
import { TransitionPresets, useTransition } from '@vueuse/core';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps<{ value: number }>();

const target = ref(props.value);
const still = ref(true);
const shown = useTransition(target, { duration: 900, transition: TransitionPresets.easeOutCubic, disabled: still });

onMounted(() => {
    if (prefersReducedMotion()) {
        return;
    }

    target.value = 0;
    requestAnimationFrame(() => {
        still.value = false;
        target.value = props.value;
    });
});

watch(
    () => props.value,
    (value) => (target.value = value),
);

const rounded = computed(() => Math.round(shown.value));
</script>

<template>
    <span>{{ rounded }}</span>
</template>
