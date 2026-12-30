<script setup lang="ts">
import Slab from '@/Components/Landing/Slab.vue';
import { useOnceInView } from '@/composables/landing/motion';
import { computed, onBeforeUnmount, ref } from 'vue';

const tiles = [
    { name: 'Merge', detail: 'PR #128 lands' },
    { name: 'Deploy', detail: 'Your pipeline says live' },
    { name: 'Test', detail: 'A browser tries it' },
    { name: 'Report', detail: 'Verdict on the PR' },
];

const root = ref<HTMLElement | null>(null);
const progress = ref(tiles.length);
const running = ref(-1);
const verdict = ref<'passed' | 'failed'>('passed');
let timers: number[] = [];

const clear = () => timers.forEach((timer) => window.clearTimeout(timer));

const rewind = () => {
    clear();
    progress.value = 0;
    running.value = -1;
};

const play = () => {
    rewind();
    timers = tiles.flatMap((_, index) => [
        window.setTimeout(() => (running.value = index), 300 + index * 1200),
        window.setTimeout(
            () => {
                progress.value = index + 1;
                running.value = -1;
            },
            1300 + index * 1200,
        ),
    ]);
};

const stateOf = (index: number) => (index < progress.value ? 'done' : index === running.value ? 'spin' : 'idle');
const failed = (index: number) => verdict.value === 'failed' && index > 1;
const dot = computed(() => Math.max(0, running.value === -1 ? progress.value - 1 : running.value) * (100 / 3));

useOnceInView(root, { rewind, play });
onBeforeUnmount(clear);
</script>

<template>
    <section id="how-it-works" class="border-line bg-card border-y py-20" aria-labelledby="flow-title">
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            <p class="text-brand text-sm font-semibold">Example run</p>
            <h2 id="flow-title" class="mt-2 text-3xl font-bold sm:text-5xl">From merge button to verdict</h2>
            <p class="text-ink-soft mt-4 max-w-xl">A merge does not start a test on its own. Proofrun waits to hear that the change is deployed.</p>

            <div ref="root" class="relative mt-12">
                <div class="flow-path" aria-hidden="true">
                    <div class="flow-dot" :style="{ transform: `translateX(${dot}%)` }"><span></span></div>
                </div>
                <ol class="relative grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4">
                    <li v-for="(tile, index) in tiles" :key="tile.name" class="flex flex-col items-center text-center">
                        <div class="flip" :class="[`is-${stateOf(index)}`, { 'is-failed': failed(index) }]" aria-hidden="true">
                            <div class="flip-card">
                                <div class="flip-side flip-front">
                                    <Slab :depth="12"><span class="flip-spinner"></span></Slab>
                                </div>
                                <div class="flip-side flip-back">
                                    <Slab :depth="12">
                                        <svg
                                            viewBox="0 0 40 40"
                                            class="stroke-card h-12 w-12 fill-none"
                                            stroke-width="5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <path :d="failed(index) ? 'M11 11L29 29M29 11L11 29' : 'M8 21L17 30L32 11'" />
                                        </svg>
                                    </Slab>
                                </div>
                            </div>
                        </div>
                        <h3 class="font-display mt-5 text-xl font-bold">{{ tile.name }}</h3>
                        <p class="text-ink-soft text-sm">{{ tile.detail }}</p>
                        <span class="sr-only">{{ failed(index) ? 'Failed' : 'Done' }}</span>
                    </li>
                </ol>
            </div>

            <div class="mt-12 flex flex-wrap items-center justify-center gap-4">
                <fieldset class="border-edge bg-paper flex rounded-lg border p-1">
                    <legend class="sr-only">Outcome of the example run</legend>
                    <label v-for="option in ['passed', 'failed'] as const" :key="option" class="switch" :class="`switch-${option}`">
                        <input v-model="verdict" type="radio" name="outcome" :value="option" class="sr-only" />
                        <span>{{ option === 'passed' ? 'Pass' : 'Fail' }}</span>
                    </label>
                </fieldset>
                <button type="button" class="btn-secondary" @click="play">Replay</button>
                <p
                    class="rounded-full px-3 py-1 font-mono text-sm"
                    :class="verdict === 'passed' ? 'bg-pass-tint text-pass' : 'bg-fail-tint text-fail'"
                    aria-live="polite"
                >
                    proofrun: {{ verdict }}
                </p>
            </div>
            <p class="text-ink-soft mt-6 text-center text-sm">Couldn't sign in, or the site is down? That is "could not test", not a fail.</p>
        </div>
    </section>
</template>
