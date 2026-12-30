<script setup lang="ts">
import CountUp from '@/Components/Dashboard/CountUp.vue';
import type { Dashboard } from '@/Components/Dashboard/types';
import Slab from '@/Components/Landing/Slab.vue';
import { computed } from 'vue';

const props = defineProps<{ today: Dashboard['today']; waiting: number; runs: number; passRate: number | null }>();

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
    { label: props.today.deployed === 1 ? 'PR deployed' : 'PRs deployed', value: props.today.deployed, dot: 'bg-brand' },
    { label: 'passed', value: props.today.passed, dot: 'bg-pass' },
    { label: 'failed', value: props.today.failed, dot: 'bg-fail' },
    { label: 'could not be tested', value: props.today.couldNotTest, dot: 'bg-waiting' },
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
                <h1 id="verdict" class="mt-4 text-5xl leading-none font-bold text-balance sm:text-7xl">
                    <span class="dash-mark">{{ headline }}</span>
                </h1>
                <p class="mt-5 max-w-xl text-lg opacity-85">{{ lede }}</p>
                <p class="font-hand text-highlight mt-4 hidden -rotate-2 text-2xl lg:block" aria-hidden="true">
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
                    <span class="text-ink-soft text-[0.65rem] font-semibold tracking-widest uppercase">pass rate, 7 days</span>
                </div>
            </div>
        </div>
        <ul class="relative mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <li v-for="(chip, index) in chips" :key="chip.dot" class="dash-chip rise" :style="{ '--step': index + 2 }">
                <span class="font-display text-ink text-5xl font-bold tabular-nums"><CountUp :value="chip.value" /></span>
                <span class="text-ink-soft mt-1 flex items-center gap-2 text-sm font-semibold">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :class="chip.dot"></span>{{ chip.label }}
                </span>
            </li>
        </ul>
    </section>
</template>
