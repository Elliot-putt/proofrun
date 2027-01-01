<script setup lang="ts">
import Closing from '@/Components/Landing/Closing.vue';
import Demo from '@/Components/Landing/Demo.vue';
import Faq from '@/Components/Landing/Faq.vue';
import Facts from '@/Components/Landing/Facts.vue';
import Flow from '@/Components/Landing/Flow.vue';
import Footer from '@/Components/Landing/Footer.vue';
import Hero from '@/Components/Landing/Hero.vue';
import Nav from '@/Components/Landing/Nav.vue';
import Story from '@/Components/Landing/Story.vue';
import { pinnedKey, pinnedQuery } from '@/landing/pinned';
import { Head } from '@inertiajs/vue3';
import { useElementBounding, useMediaQuery, useMounted, useWindowSize } from '@vueuse/core';
import { computed, provide, ref } from 'vue';
import '../../css/landing.css';

defineProps<{ canLogin?: boolean; canRegister?: boolean; faq: App.Data.Seo.FaqData[] }>();

const mounted = useMounted();
const matches = useMediaQuery(pinnedQuery);
const pinned = computed(() => mounted.value && matches.value);

provide(pinnedKey, pinned);

const afterPins = ref<HTMLElement | null>(null);
const { top: afterPinsTop } = useElementBounding(afterPins);
const { height: windowHeight } = useWindowSize();
const leftPins = computed(() => mounted.value && afterPinsTop.value < windowHeight.value);
</script>

<template>
    <Head title="AI browser testing after every deploy" />

    <div class="lp bg-paper text-ink min-h-screen" :class="{ 'is-pinned': pinned }">
        <a href="#main" class="skip-link">Skip to content</a>
        <Nav :can-login="canLogin" :can-register="canRegister" class="pin-nav w-full" :class="{ 'pin-nav-solid': leftPins }" />
        <main id="main" tabindex="-1">
            <Hero :can-register="canRegister" />
            <Flow />
            <Demo />
            <Story />
            <Facts />
            <Closing :can-register="canRegister" />
            <div ref="afterPins">
                <Faq :items="faq" />
            </div>
        </main>
        <Footer :can-login="canLogin" />
    </div>
</template>
