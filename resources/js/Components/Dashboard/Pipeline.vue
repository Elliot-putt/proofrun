<script setup lang="ts">
import CountUp from '@/Components/Dashboard/CountUp.vue';
import { Link } from '@inertiajs/vue3';
import type { Stage } from '@/Components/Dashboard/types';

defineProps<{ stages: Stage[] }>();

const names: Record<string, string> = { awaiting_deploy: 'Merged', queued: 'Queued', running: 'Testing', passed: 'Passed', failed: 'Failed' };
const tones: Record<string, string> = { awaiting_deploy: 'waiting', queued: 'brand', running: 'brand', passed: 'pass', failed: 'fail' };
const icons: Record<string, string> = {
    awaiting_deploy: 'M7 4v16M7 7a3 3 0 100-.1M7 18a3 3 0 100-.1M17 18a3 3 0 100-.1M17 15V9a3 3 0 00-3-3h-3',
    queued: 'M12 7v5l3 3M12 3a9 9 0 100 18 9 9 0 000-18z',
    running: 'M3 6h18v13H3zM3 10h18M10 13l5 2.5-2 .5-1 2z',
    passed: 'M5 13l5 5L20 7',
    failed: 'M6 6l12 12M18 6L6 18',
};
</script>

<template>
    <section class="rise" style="--step: 3" aria-labelledby="pipeline">
        <div class="flex flex-wrap items-baseline justify-between gap-4">
            <h2 id="pipeline" class="text-3xl font-bold sm:text-4xl"><span class="highlight">The pipeline</span></h2>
            <p class="font-hand text-brand -rotate-2 text-2xl">merge at one end, proof at the other</p>
        </div>
        <ol class="mt-4 grid grid-cols-2 gap-5 md:grid-cols-5">
            <li
                v-for="(stage, index) in stages"
                :key="stage.status"
                class="dash-stage last:col-span-2 md:last:col-span-1"
                :class="[`tone-${tones[stage.status]}`, { 'is-live': stage.now && !['passed', 'failed'].includes(stage.status) }]"
            >
                <span v-if="index < stages.length - 1" class="dash-wire" aria-hidden="true"></span>
                <Link
                    :href="route('runs.index', { status: stage.status, since: '24h' })"
                    class="dash-stretch"
                    :aria-label="`See ${names[stage.status]} runs`"
                />
                <span class="dash-icon" aria-hidden="true">
                    <svg
                        viewBox="0 0 24 24"
                        class="h-6 w-6 fill-none stroke-current"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path :d="icons[stage.status]" />
                    </svg>
                </span>
                <p class="font-display mt-2 text-3xl font-bold tabular-nums"><CountUp :value="stage.day" /></p>
                <p class="text-sm font-bold">{{ names[stage.status] }}</p>
                <p class="text-ink-soft mt-1 text-xs">{{ stage.note }}</p>
                <p v-if="stage.now && !['passed', 'failed'].includes(stage.status)" class="dash-now">{{ stage.now }} right now</p>
            </li>
        </ol>
    </section>
</template>
