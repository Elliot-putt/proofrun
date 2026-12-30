<script setup lang="ts">
defineProps<{ connected: boolean }>();
</script>

<template>
    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="connected ? 'bg-green-100 text-green-800' : 'bg-sunk text-ink-soft'">
        {{ connected ? 'Connected' : 'Not connected' }}
    </span>
</template>
