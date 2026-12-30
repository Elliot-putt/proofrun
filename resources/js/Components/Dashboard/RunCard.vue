<script setup lang="ts">
import { money } from '@/utils/money';
import { ago, runName } from '@/utils/format';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Link } from '@inertiajs/vue3';

const marks: Record<App.Enums.RunStatus, string> = {
    passed: '✓',
    failed: '✕',
    errored: '!',
    could_not_test: '?',
    running: '▶',
    queued: '…',
    awaiting_deploy: '⏸',
    skipped: '•',
};

defineProps<{ title: string; empty: string; runs: App.Data.Runs.RunSummaryData[]; rerun?: boolean; query?: Record<string, string> }>();
</script>

<template>
    <section class="dash-list rise" style="--step: 5" :class="rerun ? 'tone-fail' : 'tone-brand'">
        <div class="flex items-baseline justify-between gap-3">
            <h2 class="text-2xl font-bold">{{ title }}</h2>
            <Link :href="route('runs.index', query)" class="text-brand text-sm font-semibold hover:underline">See all</Link>
        </div>
        <div v-if="!runs.length" class="py-8 text-center">
            <p class="font-hand text-brand -rotate-2 text-3xl">{{ rerun ? 'nothing to fix, nice' : 'waiting for the first one' }}</p>
            <p class="text-ink-soft mt-1 text-sm">{{ empty }}</p>
        </div>
        <ul v-else class="mt-4 max-h-[30rem] space-y-2 overflow-y-auto pr-1">
            <li v-for="run in runs" :key="run.id" class="dash-run">
                <span class="dash-dot" :class="`is-${run.status}`" aria-hidden="true">{{ marks[run.status] }}</span>
                <div class="min-w-0 flex-[1_1_14rem]">
                    <Link :href="route('runs.show', run.id)" class="block truncate text-sm font-medium hover:underline">{{ runName(run) }}</Link>
                    <p class="text-ink-soft truncate text-xs">
                        {{ run.project.name }} · AI est. {{ money(run.cost) }}<template v-if="rerun && run.reason"> · {{ run.reason }}</template>
                    </p>
                </div>
                <div class="text-ink-soft flex items-center gap-2.5 text-xs">
                    <StatusBadge :status="run.status" :label="run.statusLabel" />
                    <span>{{ ago(run.finishedAt ?? run.createdAt) }}</span>
                    <Link
                        v-if="rerun"
                        :href="route('projects.runs.store', run.project.id)"
                        method="post"
                        :data="{ pull_request_number: run.pullRequestNumber }"
                        as="button"
                        class="btn-secondary btn-sm"
                    >
                        Run again
                    </Link>
                </div>
            </li>
        </ul>
    </section>
</template>
