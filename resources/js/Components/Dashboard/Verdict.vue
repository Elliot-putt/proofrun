<script setup lang="ts">
import CountUp from '@/Components/Dashboard/CountUp.vue';
import Slab from '@/Components/Landing/Slab.vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ today: App.Data.Dashboard.TodayData; waiting: number; runs: number; passRate: number | null }>();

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
const chips = computed(() => [
    {
        label: props.today.deployed === 1 ? 'PR deployed' : 'PRs deployed',
        value: props.today.deployed,
        dot: 'bg-brand',
        query: { since: '24h', on: 'started', pr: 1 },
    },
    { label: 'passed', value: props.today.passed, dot: 'bg-pass', query: { since: '24h', on: 'finished', status: 'passed' } },
    { label: 'failed', value: props.today.failed, dot: 'bg-fail', query: { since: '24h', on: 'finished', status: 'failed' } },
    { label: 'could not be tested', value: props.today.couldNotTest, dot: 'bg-waiting', query: { since: '24h', on: 'finished', status: 'untested' } },
    { label: 'skipped', value: props.today.skipped, dot: 'bg-ink-soft', query: { since: '24h', on: 'finished', status: 'skipped' } },
]);
</script>

<template>
    <section class="dash-hero rise" :class="{ 'is-failing': !healthy }" aria-labelledby="verdict">
        <div class="relative grid items-center gap-8 lg:grid-cols-[1fr_20rem]">
            <div>
                <p class="flex items-center gap-2 text-xs font-semibold tracking-[0.22em] uppercase opacity-80">
                    <span class="relative flex h-2.5 w-2.5" aria-hidden="true">
                        <span class="bg-highlight absolute inset-0 rounded-full opacity-70 motion-safe:animate-ping"></span>
                        <span class="bg-highlight h-2.5 w-2.5 rounded-full"></span>
                    </span>
                    Last 24 hours
                </p>
                <h1 id="verdict" class="mt-2 text-4xl leading-none font-bold text-balance sm:text-5xl">
                    <span class="dash-mark">{{ headline }}</span>
                </h1>
                <p class="mt-3 max-w-xl opacity-85">{{ lede }}</p>
                <p class="font-hand text-highlight mt-2 hidden -rotate-2 text-2xl lg:block" aria-hidden="true">
                    {{ healthy ? 'go on, merge something ↓' : 'start with the red ones ↓' }}
                </p>
            </div>
            <div class="dash-orbit" aria-hidden="true">
                <div class="dash-tilt">
                    <Slab :depth="24" class="dash-box">
                        <svg viewBox="0 0 220 220" class="h-full w-full fill-none" stroke-linecap="round" stroke-linejoin="round">
                            <path
                                v-if="healthy"
                                class="dash-draw stroke-card"
                                stroke-width="22"
                                pathLength="1"
                                d="M48 104L91 146C112 108 138 80 178 56"
                            />
                            <path v-else class="dash-draw stroke-card" stroke-width="22" pathLength="1" d="M70 62L150 142M150 62L70 142" />
                            <path
                                class="dash-draw dash-draw-late stroke-highlight"
                                stroke-width="16"
                                pathLength="1"
                                d="M36 178C78 166 126 164 188 171"
                            />
                        </svg>
                    </Slab>
                </div>
                <div class="dash-rate">
                    <span class="font-display text-ink text-2xl font-bold">
                        <template v-if="passRate === null">—</template><template v-else><CountUp :value="passRate" />%</template>
                    </span>
                    <span class="eyebrow">pass rate, 7 days</span>
                </div>
            </div>
        </div>
        <ul class="relative mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-5">
            <li v-for="(chip, index) in chips" :key="chip.label" class="rise" :style="{ '--step': index + 2 }">
                <Link :href="route('runs.index', chip.query)" class="dash-chip h-full">
                    <span class="font-display text-ink text-3xl font-bold tabular-nums"><CountUp :value="chip.value" /></span>
                    <span class="text-ink-soft mt-1 flex items-center gap-2 text-sm font-semibold">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="chip.dot"></span>{{ chip.label }}
                    </span>
                </Link>
            </li>
        </ul>
    </section>
</template>
