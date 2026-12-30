<script setup lang="ts">
import Icon from '@/Components/Run/Icon.vue';

defineProps<{ status: string }>();
</script>

<template>
    <span
        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
        :class="status === 'passed' ? 'bg-pass-tint text-pass' : status === 'failed' ? 'bg-fail-tint text-fail' : 'bg-sunk text-ink-soft'"
    >
        <Icon :name="status === 'passed' ? 'check' : status === 'failed' ? 'cross' : 'skip'" />
        <span class="sr-only">{{ status.replaceAll('_', ' ') }}</span>
    </span>
</template>
