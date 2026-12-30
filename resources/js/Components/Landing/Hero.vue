<script setup lang="ts">
import HeroCheckbox from '@/Components/Landing/HeroCheckbox.vue';
import Note from '@/Components/Landing/Note.vue';
import { repository } from '@/landing/links';
import { Link } from '@inertiajs/vue3';

defineProps<{ canRegister?: boolean }>();
</script>

<template>
    <section class="mx-auto grid max-w-6xl items-center gap-8 px-4 pt-8 pb-20 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:pt-16 lg:pb-28">
        <div>
            <p class="text-brand mb-5 text-sm font-semibold">Open source · MIT · bring your own AI key</p>
            <h1 class="text-5xl leading-[1.02] font-bold sm:text-7xl">
                Merged. Deployed.
                <span class="highlight whitespace-nowrap">Proven.</span>
            </h1>
            <p class="text-ink-soft mt-6 max-w-xl text-lg">
                Proofrun reads your pull request, opens a real browser on staging once your deploy says it is live, and puts the verdict back on the
                PR. You write no test scripts.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <Link v-if="canRegister" href="/register" class="btn-primary lp-btn">Get started</Link>
                <a :href="repository" class="btn-secondary lp-btn">Read the code</a>
            </div>
            <p class="text-ink-soft mt-4 text-sm">Proofrun is free. You pay your AI provider and Cloudflare.</p>
        </div>
        <div class="relative">
            <HeroCheckbox />
            <Note text="one box you don't have to tick yourself" class="absolute -bottom-6 left-0" />
        </div>
    </section>
</template>
