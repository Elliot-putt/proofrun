<script setup lang="ts">
import type { Hour } from '@/Components/Dashboard/types';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ hours: Hour[] }>();

const width = 960;
const height = 220;
const left = 28;
const floor = height - 24;
const step = computed(() => Math.max(1, Math.ceil(Math.max(0, ...props.hours.map((h) => h.passed + h.failed + h.other)) / 3)));
const scale = computed(() => step.value * 3);
const ticks = computed(() => [0, 1, 2, 3].map((n) => ({ value: n * step.value, y: floor - ((n * step.value) / scale.value) * (floor - 10) })));
const bars = computed(() => {
    const slot = (width - left) / props.hours.length;

    return props.hours.map((hour, index) => {
        const x = left + index * slot + slot * 0.19;
        let top = floor;
        const stack = (['passed', 'failed', 'other'] as const).map((kind) => {
            const size = (hour[kind] / scale.value) * (floor - 10);
            top -= size;

            return { kind, y: top, size };
        });
        const label = `${String(new Date(hour.hour).getHours()).padStart(2, '0')}:00`;

        return { ...hour, x, width: slot * 0.62, stack, label, index };
    });
});
const fills = { passed: 'dash-bar-pass', failed: 'dash-bar-fail', other: 'dash-bar-other' };
</script>

<template>
    <section class="dash-chart rise" style="--step: 4" aria-labelledby="throughput">
        <div class="flex flex-wrap items-baseline justify-between gap-4">
            <h2 id="throughput" class="text-3xl font-bold">Passed and failed</h2>
            <div class="flex flex-wrap items-center gap-4 text-xs opacity-80">
                <span><i class="dash-key-pass mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Passed</span>
                <span><i class="dash-key-fail mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Failed</span>
                <span><i class="dash-key-other mr-1.5 inline-block h-2.5 w-2.5 rounded-sm"></i>Could not test</span>
                <span>Last 24 hours, your time</span>
            </div>
        </div>
        <div class="mt-6 overflow-x-auto">
            <svg
                :viewBox="`0 0 ${width} ${height}`"
                class="min-w-[36rem]"
                role="group"
                aria-label="Passed, failed and untested runs per hour for the last 24 hours"
            >
                <g v-for="tick in ticks" :key="tick.value">
                    <line :x1="left" :x2="width" :y1="tick.y" :y2="tick.y" class="stroke-card/10" />
                    <text x="0" :y="tick.y + 3" class="fill-card/60 text-[10px]">{{ tick.value }}</text>
                </g>
                <g
                    v-for="bar in bars"
                    :key="bar.hour"
                    :class="{ 'cursor-pointer': bar.passed + bar.failed + bar.other }"
                    @click="bar.passed + bar.failed + bar.other && router.visit(route('runs.index', { hour: bar.hour }))"
                >
                    <title>{{ bar.label }}: {{ bar.passed }} passed, {{ bar.failed }} failed, {{ bar.other }} not tested</title>
                    <rect :x="bar.x" y="0" :width="bar.width" :height="floor" fill="transparent" />
                    <template v-for="part in bar.stack" :key="part.kind">
                        <rect
                            v-if="part.size"
                            :x="bar.x"
                            :y="part.y"
                            :width="bar.width"
                            :height="part.size"
                            rx="4"
                            class="dash-bar"
                            :class="fills[part.kind]"
                            :style="{ '--step': bar.index }"
                        />
                    </template>
                    <text v-if="bar.index % 3 === 0" :x="bar.x + bar.width / 2" :y="height - 6" text-anchor="middle" class="fill-card/60 text-[10px]">
                        {{ bar.label }}
                    </text>
                </g>
            </svg>
        </div>
    </section>
</template>
