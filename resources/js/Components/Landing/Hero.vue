<script setup lang="ts">
import HeroCheckbox from '@/Components/Landing/HeroCheckbox.vue';
import Note from '@/Components/Landing/Note.vue';
import PinScene from '@/Components/Landing/PinScene.vue';
import { span } from '@/composables/landing/pinned';
import { repository } from '@/landing/links';
import { Link } from '@inertiajs/vue3';

defineProps<{ canRegister?: boolean }>();

const turn = (progress: number) => span(progress, 0.05, 0.85);
const copyStyle = (progress: number) =>
    turn(progress) ? { opacity: 1 - span(progress, 0.15, 0.65), transform: `translateX(${turn(progress) * -80}px)` } : {};
const boxStyle = (progress: number) =>
    turn(progress) ? { transform: `translateX(${turn(progress) * -62}%) scale(${1 + turn(progress) * 0.3})` } : {};
</script>

<template>
    <PinScene v-slot="{ progress, pinned }" :hold="60" :settle="0" first>
        <section class="hero-section mx-auto grid w-full max-w-6xl content-center items-center gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div :style="pinned ? copyStyle(progress) : {}">
                <p class="text-brand mb-5 text-sm font-semibold">Open source · MIT · bring your own AI key</p>
                <h1 class="text-5xl leading-[1.02] font-bold sm:text-7xl">
                    Merged. Deployed.
                    <span class="highlight whitespace-nowrap">Proven.</span>
                </h1>
                <p class="text-ink-soft mt-6 max-w-xl text-lg">
                    Proofrun reads your pull request, opens a real browser on staging once your deploy says it is live, and puts the verdict back on
                    the PR. You write no test scripts.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link v-if="canRegister" href="/register" class="btn-primary lp-btn">Get started</Link>
                    <a :href="repository" class="btn-secondary lp-btn">Read the code</a>
                </div>
                <p class="text-ink-soft mt-4 text-sm">Proofrun is free. You pay your AI provider and Cloudflare.</p>
            </div>
            <div class="relative" :style="pinned ? boxStyle(progress) : {}">
                <HeroCheckbox :spin="pinned ? turn(progress) * 36 : 0" />
                <Note
                    text="one box you don't have to tick yourself"
                    class="absolute -bottom-6 left-0"
                    :style="{ opacity: pinned ? 1 - span(progress, 0, 0.3) : 1 }"
                />
            </div>
        </section>
    </PinScene>
</template>
