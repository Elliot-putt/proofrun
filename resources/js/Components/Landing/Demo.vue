<script setup lang="ts">
import DemoShop from '@/Components/Landing/DemoShop.vue';
import Note from '@/Components/Landing/Note.vue';
import { prefersReducedMotion } from '@/composables/landing/motion';
import { duration, planSteps, stateAt } from '@/landing/demo';
import { useDocumentVisibility, useIntersectionObserver, useRafFn, useWindowScroll, useWindowSize } from '@vueuse/core';
import { computed, onMounted, ref, watch } from 'vue';

const root = ref<HTMLElement | null>(null);
const time = ref(duration);
const playing = ref(false);
const onScreen = ref(false);
const tilt = ref(0);
const visibility = useDocumentVisibility();
const { y } = useWindowScroll();
const { height } = useWindowSize();

const frame = computed(() => stateAt(time.value));
const state = computed(() => frame.value.state);
const log = computed(() => frame.value.log.slice(-3));

const { pause, resume } = useRafFn(
    ({ delta }) => {
        time.value = time.value >= duration ? 0 : Math.min(duration, time.value + Math.min(delta, 100));
    },
    { immediate: false },
);

watch([playing, onScreen, visibility], () => (playing.value && onScreen.value && visibility.value === 'visible' ? resume() : pause()));

useIntersectionObserver(root, ([entry]) => (onScreen.value = entry.isIntersecting), { threshold: 0.15 });

const updateTilt = () => {
    if (!root.value || prefersReducedMotion()) {
        tilt.value = 0;

        return;
    }

    const top = root.value.getBoundingClientRect().top;
    tilt.value = Math.max(0, Math.min(1, (top - height.value * 0.15) / (height.value * 0.6))) * 6;
};

watch([y, height], updateTilt);

onMounted(() => {
    updateTilt();

    if (!prefersReducedMotion()) {
        time.value = 0;
        playing.value = true;
    }
});
</script>

<template>
    <section class="mx-auto max-w-6xl px-4 py-24 sm:px-6" aria-labelledby="demo-title">
        <div class="flex items-end justify-between gap-6">
            <div>
                <h2 id="demo-title" class="text-3xl font-bold sm:text-5xl">Watch it work</h2>
                <p class="text-ink-soft mt-4 max-w-xl">A pull request adds discount codes. Here is the kind of run that follows the deploy.</p>
            </div>
            <Note text="it types secret names, never your password" />
        </div>

        <div ref="root" class="mt-10 [perspective:1400px]">
            <div class="demo-window" :style="{ transform: `rotateX(${tilt}deg)` }">
                <div class="border-line bg-sunk flex items-center gap-3 border-b px-4 py-2">
                    <span class="hidden gap-1.5 sm:flex" aria-hidden="true">
                        <i v-for="dot in 3" :key="dot" class="bg-edge/50 h-2.5 w-2.5 rounded-full"></i>
                    </span>
                    <span class="text-ink-soft min-w-0 flex-1 text-xs font-medium sm:text-center sm:text-sm">Example run, not live data</span>
                    <button type="button" class="btn-secondary !px-3 !py-1" @click="playing = !playing">{{ playing ? 'Pause' : 'Play' }}</button>
                </div>

                <ol class="sr-only">
                    <li>Proofrun goes to the staging login page.</li>
                    <li>It types the secret names CRED_1_USERNAME and CRED_1_PASSWORD. The fields show dots.</li>
                    <li>It adds an item to the basket and applies the code SAVE10.</li>
                    <li>The total changes from £24.00 to £21.60 and stays that way after a reload.</li>
                    <li>It saves screenshots, comments on the pull request and adds the label proofrun: passed.</li>
                </ol>

                <div class="grid md:grid-cols-[17rem_1fr]" aria-hidden="true">
                    <div class="border-line border-b p-4 md:border-r md:border-b-0">
                        <p class="font-semibold"><span class="text-ink-soft font-mono">#128</span> Add discount codes to checkout</p>
                        <p
                            class="mt-2 inline-block rounded-full px-2.5 py-0.5 font-mono text-xs"
                            :class="state.label ? 'bg-pass-tint text-pass demo-pop' : 'bg-brand-tint text-brand'"
                        >
                            {{ state.label ? 'proofrun: passed' : 'testing…' }}
                        </p>
                        <ul class="mt-4 space-y-2 text-sm">
                            <li v-for="(step, index) in planSteps" :key="step" class="flex items-start gap-2">
                                <span class="demo-tick" :class="{ 'is-done': state.step > index }">✓</span>
                                <span :class="state.step > index ? 'text-ink' : 'text-ink-soft'">{{ step }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="bg-sunk/50 relative min-w-0 p-3 sm:p-4">
                        <DemoShop :state="state" />
                        <div class="mt-3 flex h-12 items-center gap-2">
                            <span class="text-ink-soft text-xs">Screenshots</span>
                            <span v-for="shot in state.shots" :key="shot" class="demo-shot"> <i></i><i></i><i></i> </span>
                        </div>
                        <Transition name="demo-comment">
                            <div v-if="state.comment" class="demo-comment">
                                <p class="font-display font-bold">Proofrun: Passed</p>
                                <p class="text-ink-soft mt-1">SAVE10 takes 10% off and the total survives a reload.</p>
                                <ul class="mt-2 hidden sm:block">
                                    <li v-for="step in planSteps" :key="step"><strong class="text-pass">passed</strong> {{ step }}</li>
                                </ul>
                                <p class="text-brand mt-2 underline">Full report and screenshots</p>
                            </div>
                        </Transition>
                    </div>
                </div>

                <div class="bg-ink text-card h-20 overflow-hidden px-4 py-2 font-mono text-[11px] leading-5 sm:text-xs" aria-hidden="true">
                    <p v-for="line in log" :key="line" class="truncate"><span class="text-highlight">›</span> {{ line }}</p>
                </div>
            </div>
        </div>
    </section>
</template>
