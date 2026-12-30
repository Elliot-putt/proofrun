<script setup lang="ts">
import FlowCard from '@/Components/Landing/FlowCard.vue';
import PinScene from '@/Components/Landing/PinScene.vue';
import ScrubProgress from '@/Components/Landing/ScrubProgress';
import { useOnceInView } from '@/composables/landing/motion';
import { clamp, pinnedKey } from '@/composables/landing/pinned';
import { useRafFn } from '@vueuse/core';
import { inject, ref, watch } from 'vue';

const cards = [
    { name: 'Merge', detail: 'PR #128 lands' },
    { name: 'Deploy', detail: 'Your pipeline says live' },
    { name: 'Test', detail: 'A browser tries it' },
    { name: 'Report', detail: 'Verdict on the PR' },
];

const pinned = inject(pinnedKey, ref(false));
const root = ref<HTMLElement | null>(null);
const played = ref<number | null>(null);
const verdict = ref<'passed' | 'failed'>('passed');

const { pause, resume } = useRafFn(
    ({ delta }) => {
        played.value = Math.min(cards.length, (played.value ?? 0) + Math.min(delta, 100) / 1500);

        if (played.value === cards.length) {
            pause();
        }
    },
    { immediate: false },
);

const play = () => {
    played.value = 0;
    resume();
};

const scrub = () => {
    pause();
    played.value = null;
};

const valueAt = (progress: number) => played.value ?? (pinned.value ? clamp(progress * 1.12) * cards.length : cards.length);

watch(pinned, scrub);

useOnceInView(root, {
    rewind: () => (played.value = 0),
    play: () => {
        if (!pinned.value) {
            play();
        }
    },
    threshold: 0.25,
});
</script>

<template>
    <PinScene v-slot="{ progress }" :hold="170" anchor="how-it-works" tone="bg-card">
        <ScrubProgress :progress="progress" @scrub="scrub" />
        <section class="landing-section bg-card py-20" aria-labelledby="flow-title">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-brand text-sm font-semibold">Example run</p>
                        <h2 id="flow-title" class="mt-2 text-3xl font-bold sm:text-5xl">From merge button to verdict</h2>
                        <p class="text-ink-soft mt-3 max-w-xl">
                            A merge does not start a test on its own. Proofrun waits to hear that the change is deployed.
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <fieldset class="border-edge bg-paper flex rounded-lg border p-1">
                            <legend class="sr-only">Outcome of the example run</legend>
                            <label v-for="option in ['passed', 'failed'] as const" :key="option" class="switch" :class="`switch-${option}`">
                                <input v-model="verdict" type="radio" name="outcome" :value="option" class="sr-only" />
                                <span>{{ option === 'passed' ? 'Pass' : 'Fail' }}</span>
                            </label>
                        </fieldset>
                        <button type="button" class="btn-secondary" @click="play">Replay</button>
                    </div>
                </div>

                <div ref="root" class="relative mt-10">
                    <div class="flow-wire" aria-hidden="true">
                        <div class="wire-base"></div>
                        <div class="wire-lit" :style="{ clipPath: `inset(0 ${100 - (valueAt(progress) / cards.length) * 100}% 0 0)` }"></div>
                        <span
                            v-for="(card, index) in cards"
                            :key="card.name"
                            class="wire-node"
                            :class="{ 'is-lit': valueAt(progress) > index }"
                            :style="{ left: `${12.5 + index * 25}%` }"
                        ></span>
                    </div>
                    <ol class="relative grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <FlowCard
                            v-for="(card, index) in cards"
                            :key="card.name"
                            :index="index"
                            :name="card.name"
                            :detail="card.detail"
                            :t="clamp(valueAt(progress) - index)"
                            :failed="verdict === 'failed'"
                        />
                    </ol>
                </div>

                <p class="text-ink-soft mt-8 text-center text-sm" aria-live="polite">
                    <span class="sr-only">Label: proofrun: {{ verdict }}. </span>
                    Couldn't sign in, or the site is down? That is "could not test", not a fail.
                </p>
            </div>
        </section>
    </PinScene>
</template>
