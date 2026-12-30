<script setup lang="ts">
import type { Dashboard } from '@/Components/Dashboard/types';
import { computed } from 'vue';

const props = defineProps<{ today: Dashboard['today']; waiting: number; runs: number }>();

const healthy = computed(() => props.today.failed === 0);
const headline = computed(() => {
    if (props.today.failed > 0) {
        return `${props.today.failed} ${props.today.failed === 1 ? 'run' : 'runs'} failed today`;
    }

    return props.runs === 0 ? 'Nothing tested yet' : 'All clear';
});
const lede = computed(() => {
    if (props.today.failed > 0) {
        return 'A change broke something. See why under What’s failing.';
    }

    return props.waiting > 0 ? 'Some runs are waiting on you below.' : 'Nothing has failed and nothing is waiting on you.';
});
</script>

<template>
    <section aria-labelledby="verdict">
        <div class="flex items-center gap-3">
            <span class="relative flex h-2 w-2" aria-hidden="true">
                <span v-if="!healthy" class="bg-fail absolute inset-0 rounded-full opacity-60 motion-safe:animate-ping"></span>
                <span class="h-2 w-2 rounded-full" :class="healthy ? 'bg-pass' : 'bg-fail'"></span>
            </span>
            <span class="text-ink-soft text-[0.65rem] font-medium tracking-[0.22em] uppercase">Proofrun</span>
        </div>
        <h1 id="verdict" class="mt-5 max-w-3xl text-4xl leading-none font-semibold text-balance sm:text-6xl">
            {{ headline }}<span :class="healthy ? 'text-pass' : 'text-fail'">.</span>
        </h1>
        <p class="text-ink-soft mt-3 max-w-2xl text-lg">{{ lede }}</p>
        <p class="text-ink-soft mt-6 flex flex-wrap gap-x-2 gap-y-1">
            <span
                ><b class="text-ink tabular-nums">{{ today.deployed }}</b> {{ today.deployed === 1 ? 'PR' : 'PRs' }} deployed</span
            >
            <span aria-hidden="true">·</span>
            <span
                ><b class="text-pass tabular-nums">{{ today.passed }}</b> passed</span
            >
            <span aria-hidden="true">·</span>
            <span
                ><b class="tabular-nums" :class="today.failed ? 'text-fail' : 'text-ink'">{{ today.failed }}</b> failed</span
            >
            <span aria-hidden="true">·</span>
            <span
                ><b class="tabular-nums" :class="today.couldNotTest ? 'text-waiting' : 'text-ink'">{{ today.couldNotTest }}</b> could not be
                tested</span
            >
            <span>in the last 24 hours</span>
        </p>
    </section>
</template>
