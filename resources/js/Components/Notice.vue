<script setup lang="ts">
defineProps<{ tone: 'success' | 'warning' | 'error' }>();

const tones = {
    success: 'border-green-200 bg-green-50 text-green-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    error: 'border-red-200 bg-red-50 text-red-800',
};
</script>

<template>
    <div class="rounded-md border p-3 text-sm" :class="tones[tone]">
        <slot />
    </div>
</template>
