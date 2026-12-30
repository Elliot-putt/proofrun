<script setup lang="ts">
import { money } from '@/utils/money';
import StatusBadge from '@/Components/StatusBadge.vue';
import { ago, runName } from '@/utils/format';
import { Link } from '@inertiajs/vue3';

defineProps<{ fixes: App.Data.Runs.FixListItemData[] }>();

const badges: Record<App.Enums.FixStatus, { tone: string; label: string }> = {
    queued: { tone: 'queued', label: 'Queued' },
    running: { tone: 'running', label: 'Fixing' },
    opened: { tone: 'passed', label: 'Pull request open' },
    no_fix: { tone: 'could_not_test', label: 'No fix found' },
    failed: { tone: 'failed', label: 'Fix failed' },
};
</script>

<template>
    <p v-if="fixes.length === 0" class="hint">
        No fixes yet. One appears here when a run fails on a project with automatic fixes on, or when you press Try a fix.
    </p>
    <ul v-else class="divide-sunk mt-3 divide-y">
        <li v-for="fix in fixes" :key="fix.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
            <Link :href="route('runs.show', fix.runId)" class="hover:bg-paper min-w-0 flex-1 basis-64">
                <span class="text-ink block truncate text-sm font-medium">{{ runName(fix) }}</span>
                <span class="block truncate text-xs text-gray-500">
                    {{ fix.projectName }} · {{ ago(fix.createdAt) }} · AI est. {{ money(fix.cost)
                    }}<template v-if="fix.summary"> · {{ fix.summary }}</template>
                </span>
            </Link>
            <StatusBadge :status="badges[fix.status].tone" :label="badges[fix.status].label" />
            <a v-if="fix.pullRequestUrl" :href="fix.pullRequestUrl" target="_blank" rel="noreferrer" class="btn-secondary btn-sm"
                >Review pull request</a
            >
        </li>
    </ul>
</template>
