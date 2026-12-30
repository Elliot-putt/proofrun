<script setup lang="ts">
import type { Stage } from '@/Components/Dashboard/types';

defineProps<{ stages: Stage[] }>();

const names: Record<string, string> = { awaiting_deploy: 'Merged', queued: 'Queued', running: 'Testing', passed: 'Passed', failed: 'Failed' };
const badges: Record<string, string> = { awaiting_deploy: 'bg-waiting', queued: 'bg-brand', running: 'bg-brand', failed: 'bg-fail' };
</script>

<template>
    <section aria-labelledby="pipeline">
        <div class="flex flex-wrap items-baseline justify-between gap-4">
            <h2 id="pipeline" class="text-3xl font-semibold">The pipeline</h2>
            <p class="text-ink-soft text-[0.65rem] font-medium tracking-[0.22em] uppercase">Last 24h counts · badge is right now</p>
        </div>
        <div class="relative mt-10">
            <div class="bg-line absolute top-5 right-[8%] left-[8%] hidden h-px md:block" aria-hidden="true"></div>
            <ol class="relative grid grid-cols-2 gap-x-4 gap-y-12 md:grid-cols-5">
                <li v-for="(stage, index) in stages" :key="stage.status" class="flex flex-col items-center text-center">
                    <div class="bg-paper ring-line text-ink-soft relative flex h-10 w-10 items-center justify-center rounded-full ring-1">
                        <span
                            v-if="stage.status === 'running' && stage.now"
                            class="bg-brand-tint absolute inset-1 rounded-full motion-safe:animate-pulse"
                            aria-hidden="true"
                        ></span>
                        <span class="relative">{{ index + 1 }}</span>
                        <span
                            v-if="stage.now && badges[stage.status]"
                            class="text-card absolute -top-1 -right-1.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[0.6rem] font-semibold"
                            :class="badges[stage.status]"
                            >{{ stage.now }}</span
                        >
                    </div>
                    <p class="mt-4 text-sm font-semibold">{{ names[stage.status] }}</p>
                    <p class="text-ink-soft mt-0.5 max-w-[18ch] text-xs">{{ stage.note }}</p>
                    <p class="font-display mt-5 text-3xl tabular-nums" :class="{ 'text-fail': stage.status === 'failed' && stage.day }">
                        {{ stage.day }}
                    </p>
                    <p class="text-ink-soft mt-1 text-[0.65rem] tracking-widest uppercase">last 24h · {{ stage.now }} now</p>
                </li>
            </ol>
        </div>
    </section>
</template>
