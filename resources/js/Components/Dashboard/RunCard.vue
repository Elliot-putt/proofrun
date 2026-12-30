<script setup lang="ts">
import { ago, runName, type DashboardRun } from '@/Components/Dashboard/types';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{ title: string; empty: string; runs: DashboardRun[]; rerun?: boolean }>();
</script>

<template>
    <section class="border-line bg-card min-w-0 rounded-xl border p-5">
        <h2 class="text-xl font-semibold">{{ title }}</h2>
        <p v-if="!runs.length" class="text-ink-soft mt-4 text-sm">{{ empty }}</p>
        <ul v-else class="divide-line mt-4 max-h-[30rem] divide-y overflow-y-auto">
            <li v-for="run in runs" :key="run.id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-3 first:pt-0">
                <div class="min-w-0 flex-[1_1_14rem]">
                    <Link :href="route('runs.show', run.id)" class="block truncate text-sm font-medium hover:underline">{{ runName(run) }}</Link>
                    <p class="text-ink-soft truncate text-xs">
                        {{ run.project.name }}<template v-if="rerun && run.reason"> · {{ run.reason }}</template>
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
                        class="btn-secondary !px-3 !py-1 !text-xs"
                    >
                        Run again
                    </Link>
                </div>
            </li>
        </ul>
    </section>
</template>
