<script setup lang="ts">
import Slab from '@/Components/Landing/Slab.vue';
import { computed } from 'vue';

const props = defineProps<{ run: App.Data.Runs.RunDetailData }>();

const shapes: Partial<Record<App.Enums.RunStatus, string>> = {
    passed: 'M48 104L91 146C112 108 138 80 178 56',
    failed: 'M70 62L150 142M150 62L70 142',
    errored: 'M70 62L150 142M150 62L70 142',
};
const shape = computed(() => shapes[props.run.status] ?? 'M60 100h.1M110 100h.1M160 100h.1');
const note = computed(() => ({ passed: 'proven.', failed: 'worth a look', errored: 'worth a look' })[props.run.status as string]);
</script>

<template>
    <section class="run-card run-result flex items-start gap-6 p-5 [overflow-wrap:anywhere] sm:p-7" aria-label="Result">
        <div class="hidden shrink-0 text-center [perspective:800px] sm:block" aria-hidden="true">
            <Slab :depth="15" class="run-mark" :class="`is-${run.status}`">
                <svg viewBox="0 0 220 220" class="h-full w-full fill-none" stroke-linecap="round" stroke-linejoin="round">
                    <path class="stroke-card" stroke-width="22" :d="shape" />
                    <path class="stroke-highlight" stroke-width="16" d="M36 178C78 166 126 164 188 171" />
                </svg>
            </Slab>
            <p v-if="note" class="font-hand text-brand mt-5 -rotate-3 text-2xl">{{ note }}</p>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-brand text-sm font-semibold">Result</p>
            <p class="font-display mt-1 text-4xl leading-none font-bold sm:text-5xl">
                <span class="highlight">{{ run.statusLabel }}.</span>
            </p>
            <p v-if="run.summary" class="text-ink mt-4">{{ run.summary }}</p>
            <p v-if="run.error" class="text-fail mt-2 text-sm whitespace-pre-wrap">{{ run.error }}</p>
        </div>
    </section>
</template>
