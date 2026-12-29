<script setup lang="ts">
import StatusBadge from '@/Components/StatusBadge.vue';
import type { RunSummary } from '@/types/proofrun';
import { Link } from '@inertiajs/vue3';

defineProps<{ runs: RunSummary[] }>();
</script>

<template>
    <p v-if="runs.length === 0" class="hint">No test runs yet. They appear here when a pull request merges or you start one.</p>
    <ul v-else class="mt-3 divide-y divide-gray-100">
        <li v-for="run in runs" :key="run.id">
            <Link :href="route('runs.show', run.id)" class="flex items-center justify-between gap-4 py-3 hover:bg-gray-50">
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium text-gray-900">
                        {{ run.pullRequestNumber ? `#${run.pullRequestNumber} ${run.title ?? ''}` : 'Smoke test' }}
                    </span>
                    <span class="block text-xs text-gray-500">{{ run.project.name }} · {{ new Date(run.createdAt).toLocaleString() }}</span>
                </span>
                <StatusBadge :status="run.status" :label="run.statusLabel" />
            </Link>
        </li>
    </ul>
</template>
