<script setup lang="ts">
defineProps<{ status: string; label?: string }>();

const colours: Record<string, string> = {
    passed: 'bg-green-100 text-green-800',
    failed: 'bg-red-100 text-red-800',
    errored: 'bg-red-100 text-red-800',
    running: 'bg-blue-100 text-blue-800',
    queued: 'bg-blue-100 text-blue-800',
    awaiting_deploy: 'bg-amber-100 text-amber-800',
    could_not_test: 'bg-amber-100 text-amber-800',
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
        :class="colours[status] ?? 'bg-gray-100 text-gray-700'"
    >
        <span class="h-1.5 w-1.5 rounded-full bg-current" :class="{ 'animate-pulse': status === 'running' || status === 'queued' }"></span>
        {{ label ?? status.replaceAll('_', ' ') }}
    </span>
</template>
