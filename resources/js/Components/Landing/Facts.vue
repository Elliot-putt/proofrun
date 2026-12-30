<script setup lang="ts">
import PinScene from '@/Components/Landing/PinScene.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { useOnceInView } from '@/composables/landing/motion';
import { span } from '@/composables/landing/pinned';
import { providers } from '@/landing/providers';
import { TransitionPresets, useTransition } from '@vueuse/core';
import { ref } from 'vue';

const facts = [
    { value: providers.length, label: 'AI providers to choose from' },
    { value: 18, label: 'browser tools, and no shell or file access' },
    { value: 1, label: 'fresh container per run on Cloudflare' },
    { value: 0, label: 'passwords in the prompt' },
    { value: 15, label: 'minute time limit on a run, by default' },
];

const root = ref<HTMLElement | null>(null);
const progress = ref(1);
const duration = ref(0);
const eased = useTransition(progress, { duration, transition: TransitionPresets.easeOutCubic });

useOnceInView(root, {
    rewind: () => (progress.value = 0),
    play: () => {
        duration.value = 1200;
        progress.value = 1;
    },
    threshold: 0.3,
});
</script>

<template>
    <PinScene v-slot="{ progress: scrolled, pinned }" :hold="60">
        <section class="landing-section mx-auto max-w-6xl px-4 py-24 sm:px-6" aria-labelledby="facts-title">
            <h2 id="facts-title" class="text-3xl font-bold sm:text-5xl">The small print, in big numbers</h2>
            <dl ref="root" class="mt-12 grid grid-cols-2 gap-x-6 gap-y-10 md:grid-cols-5">
                <div v-for="fact in facts" :key="fact.label" class="border-ink flex flex-col border-t-2 pt-4">
                    <dt class="text-ink-soft order-2 mt-2 text-sm">{{ fact.label }}</dt>
                    <dd class="font-display text-6xl font-bold tabular-nums">
                        <span aria-hidden="true">{{ Math.round(fact.value * (pinned ? span(scrolled, 0, 0.6) : eased)) }}</span>
                        <span class="sr-only">{{ fact.value }}</span>
                    </dd>
                </div>
            </dl>
            <ul class="mt-14 flex flex-wrap gap-3">
                <li
                    v-for="provider in providers"
                    :key="provider.id"
                    class="border-line bg-card flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-medium"
                >
                    <ProviderIcon :name="provider.id" class="text-lg" />
                    {{ provider.label }}
                </li>
            </ul>
        </section>
    </PinScene>
</template>
