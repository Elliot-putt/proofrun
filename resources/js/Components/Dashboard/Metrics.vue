<script setup lang="ts">
import { duration } from '@/utils/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ metrics: App.Data.Dashboard.MetricsData }>();

const most = computed(() => Math.max(1, ...props.metrics.reasons.map((item) => item.count)));
const groups = computed(() => ({
    time: [
        { label: 'Median', value: duration(props.metrics.median) },
        { label: '95th percentile', value: duration(props.metrics.p95) },
    ],
    results: [
        { label: 'Pass rate', value: props.metrics.passRate === null ? '—' : `${props.metrics.passRate}%` },
        { label: 'Finished runs', value: props.metrics.runs },
    ],
}));
</script>

<template>
    <details class="group dash-list rise" style="--step: 6" open>
        <summary class="text-ink-soft hover:text-ink flex cursor-pointer list-none items-baseline justify-between">
            <span
                ><span class="font-display text-ink mr-3 text-2xl font-bold">Metrics</span
                ><span class="text-[0.65rem] tracking-[0.22em] uppercase">last 7 days</span></span
            >
            <span class="text-xs transition-transform group-open:rotate-180" aria-hidden="true">▾</span>
        </summary>
        <div class="mt-4 grid gap-6 sm:grid-cols-3 xl:grid-cols-1">
            <div>
                <h3 class="text-xl">Test time</h3>
                <dl class="divide-line mt-3 divide-y">
                    <div v-for="row in groups.time" :key="row.label" class="flex items-baseline justify-between py-2.5">
                        <dt class="text-ink-soft text-sm">{{ row.label }}</dt>
                        <dd class="font-display text-2xl">{{ row.value }}</dd>
                    </div>
                </dl>
            </div>
            <div>
                <h3 class="text-xl">Top failure reasons</h3>
                <p v-if="!metrics.reasons.length" class="text-ink-soft mt-3 text-sm">No failed runs.</p>
                <ul v-else class="divide-line mt-3 divide-y">
                    <li v-for="item in metrics.reasons" :key="item.reason" class="py-2.5">
                        <div class="flex justify-between gap-3 text-sm">
                            <Link
                                :href="route('runs.index', { q: item.reason.replace('…', ''), since: '7d', on: 'finished' })"
                                class="min-w-0 break-words hover:underline"
                                >{{ item.reason }}</Link><span class="tabular-nums">{{ item.count }}</span>
                        </div>
                        <span class="bg-sunk mt-1.5 block h-1.5 overflow-hidden rounded-full" aria-hidden="true">
                            <span class="bg-fail dash-grow block h-full rounded-full" :style="{ width: `${(item.count / most) * 100}%` }"></span>
                        </span>
                    </li>
                </ul>
            </div>
            <div>
                <h3 class="text-xl">Results</h3>
                <dl class="divide-line mt-3 divide-y">
                    <div v-for="row in groups.results" :key="row.label" class="flex items-baseline justify-between py-2.5">
                        <dt class="text-ink-soft text-sm">{{ row.label }}</dt>
                        <dd class="font-display text-2xl">{{ row.value }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </details>
</template>
