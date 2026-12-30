<script setup lang="ts">
defineProps<{ status: string; label?: string }>();

const colours: Record<string, string> = {
    passed: 'bg-pass-tint text-pass',
    failed: 'bg-fail-tint text-fail',
    errored: 'bg-fail-tint text-fail',
    running: 'bg-brand-tint text-brand',
    queued: 'bg-brand-tint text-brand',
    awaiting_deploy: 'bg-waiting-tint text-waiting',
    could_not_test: 'bg-waiting-tint text-waiting',
    skipped: 'bg-sunk text-ink-soft',
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
        :class="colours[status] ?? 'bg-sunk text-gray-700'"
    >
        <span
            class="h-1.5 w-1.5 rounded-full bg-current"
            :class="{ 'motion-safe:animate-pulse': status === 'running' || status === 'queued' }"
        ></span>
        {{ label ?? status.replaceAll('_', ' ') }}
    </span>
</template>
