<script setup lang="ts">
import { ago, runName, type DashboardRun } from '@/Components/Dashboard/types';
import { Link } from '@inertiajs/vue3';

defineProps<{ runs: DashboardRun[] }>();
</script>

<template>
    <section class="border-waiting/30 overflow-hidden rounded-xl border" role="region" aria-labelledby="attention">
        <header class="bg-waiting-tint flex flex-wrap items-center gap-3 px-5 py-3">
            <span class="bg-waiting h-1.5 w-1.5 rounded-full" aria-hidden="true"></span>
            <h2 id="attention" class="text-waiting font-sans text-sm font-semibold">Waiting on you · {{ runs.length }}</h2>
            <p class="text-waiting text-xs">Merged but not deployed, or stuck for over 30 minutes</p>
        </header>
        <ul class="divide-line bg-card divide-y">
            <li v-for="run in runs" :key="run.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                <Link :href="route('runs.show', run.id)" class="min-w-0 flex-1 truncate text-sm font-medium hover:underline">
                    <span class="text-ink-soft font-mono text-xs">{{ run.project.name }}</span> {{ runName(run) }}
                </Link>
                <span class="text-ink-soft flex items-center gap-3 text-xs">
                    <span>{{ run.statusLabel }} · {{ ago(run.createdAt) }}</span>
                    <Link
                        v-if="run.status === 'awaiting_deploy'"
                        :href="route('runs.deployed', run.id)"
                        method="post"
                        as="button"
                        class="btn-secondary !px-3 !py-1 !text-xs"
                    >
                        Test it now
                    </Link>
                </span>
            </li>
        </ul>
    </section>
</template>
