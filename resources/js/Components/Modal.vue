<script setup lang="ts">
import { useEventListener } from '@vueuse/core';

const props = defineProps<{ show: boolean; labelledby: string }>();
const emit = defineEmits<{ close: [] }>();

useEventListener('keydown', (event: KeyboardEvent) => {
    if (event.key === 'Escape' && props.show) {
        emit('close');
    }
});
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" :aria-labelledby="labelledby">
        <div class="fixed inset-0 bg-gray-500/75" aria-hidden="true" @click="emit('close')"></div>
        <div class="bg-card relative w-full max-w-lg overflow-hidden rounded-lg shadow-xl">
            <slot />
        </div>
    </div>
</template>
