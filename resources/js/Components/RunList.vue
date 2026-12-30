<script setup lang="ts">
import { money } from '@/utils/money';
import StatusBadge from '@/Components/StatusBadge.vue';
import { runName } from '@/utils/format';
import { Link } from '@inertiajs/vue3';

defineProps<{ runs: App.Data.Runs.RunSummaryData[] }>();
</script>

<template>
    <p v-if="runs.length === 0" class="hint">No test runs yet. They appear here when a pull request merges or you start one.</p>
    <ul v-else class="divide-sunk mt-3 divide-y">
        <li v-for="run in runs" :key="run.id">
            <Link :href="route('runs.show', run.id)" class="hover:bg-paper flex items-center justify-between gap-4 py-3">
                <span class="min-w-0">
                    <span class="text-ink block truncate text-sm font-medium">{{ runName(run) }}</span>
                    <span class="block text-xs text-gray-500"
                        >{{ run.project.name }} · {{ new Date(run.createdAt).toLocaleString() }} · AI est. {{ money(run.cost) }}</span
                    >
                </span>
                <StatusBadge :status="run.status" :label="run.statusLabel" />
            </Link>
        </li>
    </ul>
</template>
