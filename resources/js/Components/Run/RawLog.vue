<script setup lang="ts">
import { withoutVerdict } from '@/utils/transcript';

defineProps<{ log: App.Data.Runs.RunLogEntryData[]; finished: boolean }>();
</script>

<template>
    <details class="run-card p-4 sm:p-6">
        <summary class="card-title cursor-pointer">{{ finished ? 'Raw log' : 'Raw live log' }}</summary>
        <p v-if="!log.length" class="hint">{{ finished ? 'Nothing was logged.' : 'Waiting for the tester to start…' }}</p>
        <ul v-else class="bg-ink text-sunk mt-3 max-h-96 space-y-1 overflow-auto rounded-md p-4 font-mono text-xs" tabindex="0">
            <li v-for="(line, index) in log" :key="index" class="break-all whitespace-pre-wrap" :class="{ 'text-red-300': line.type === 'error' }">
                {{ line.type === 'text' ? withoutVerdict(line.text) : line.text }}
            </li>
        </ul>
    </details>
</template>
