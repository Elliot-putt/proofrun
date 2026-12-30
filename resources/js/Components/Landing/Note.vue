<script setup lang="ts">
defineProps<{ text: string; flip?: boolean }>();
</script>

<template>
    <div aria-hidden="true" class="font-hand text-brand pointer-events-none hidden items-end gap-1 text-2xl leading-6 lg:flex">
        <span class="max-w-44 -rotate-3" :class="{ 'order-2': flip }">{{ text }}</span>
        <svg viewBox="0 0 80 50" class="stroke-brand h-10 w-16 fill-none" :class="{ '-scale-x-100': flip }" stroke-width="2.5" stroke-linecap="round">
            <path d="M4 42C28 46 54 36 70 10" />
            <path d="M58 13L71 8L72 23" />
        </svg>
    </div>
</template>
