<script setup lang="ts">
import type { Hour } from '@/Components/Dashboard/types';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ hours: Hour[] }>();

const kinds = ['passed', 'failed', 'other'] as const;
const total = (hour: Hour) => hour.passed + hour.failed + hour.other;
const scale = computed(() => Math.max(1, Math.ceil(Math.max(0, ...props.hours.map(total)) / 3)) * 3);
const ticks = computed(() => [3, 2, 1, 0].map((n) => (n * scale.value) / 3));
const bars = computed(() =>
    props.hours.map((hour, index) => {
        const label = `${String(new Date(hour.hour).getHours()).padStart(2, '0')}:00`;

        return {
            ...hour,
            index,
            label,
            total: total(hour),
            title: `${label}: ${hour.passed} passed, ${hour.failed} failed, ${hour.other} not tested`,
        };
    }),
);
</script>

<template>
    <section class="dash-chart rise" style="--step: 4" aria-labelledby="throughput">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
            <h2 id="throughput" class="text-2xl font-bold sm:text-3xl">Passed and failed</h2>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs opacity-80">
                <span><i class="dash-key-pass mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Passed</span>
                <span><i class="dash-key-fail mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Failed</span>
                <span><i class="dash-key-other mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Could not test</span>
                <span>Last 24 hours, your time</span>
            </div>
        </div>
        <div class="dash-plot" role="group" aria-label="Runs finished per hour for the last 24 hours">
            <div class="dash-ticks" aria-hidden="true">
                <span v-for="tick in ticks" :key="tick">{{ tick }}</span>
            </div>
            <div class="dash-bars">
                <div class="dash-grid" aria-hidden="true"><i v-for="tick in ticks" :key="tick"></i></div>
                <component
                    :is="bar.total ? Link : 'div'"
                    v-for="bar in bars"
                    :key="bar.hour"
                    :href="bar.total ? route('runs.index', { hour: bar.hour }) : undefined"
                    class="dash-column"
                    :title="bar.title"
                    :aria-label="bar.total ? bar.title : undefined"
                >
                    <template v-for="kind in kinds" :key="kind">
                        <span
                            v-if="bar[kind]"
                            class="dash-bar"
                            :class="`dash-bar-${kind}`"
                            :style="{ height: `${(bar[kind] / scale) * 100}%`, '--step': bar.index }"
                        ></span>
                    </template>
                </component>
            </div>
            <div class="dash-hours" aria-hidden="true">
                <span v-for="bar in bars" :key="bar.hour">
                    <b v-if="bar.index % 6 === 0">{{ bar.label }}</b>
                    <b v-else-if="bar.index % 3 === 0" class="hidden sm:inline">{{ bar.label }}</b>
                </span>
            </div>
        </div>
    </section>
</template>
