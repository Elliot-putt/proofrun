<script setup lang="ts">
import Closing from '@/Components/Landing/Closing.vue';
import Demo from '@/Components/Landing/Demo.vue';
import Facts from '@/Components/Landing/Facts.vue';
import Flow from '@/Components/Landing/Flow.vue';
import Footer from '@/Components/Landing/Footer.vue';
import Hero from '@/Components/Landing/Hero.vue';
import Nav from '@/Components/Landing/Nav.vue';
import Story from '@/Components/Landing/Story.vue';
import { Head } from '@inertiajs/vue3';
import '../../css/landing.css';

defineProps<{ canLogin?: boolean; canRegister?: boolean }>();
</script>

<template>
    <Head title="Merged. Deployed. Proven." />

    <div class="lp bg-paper text-ink min-h-screen">
        <a href="#main" class="skip-link">Skip to content</a>
        <div class="flex min-h-dvh flex-col">
            <Nav :can-login="canLogin" :can-register="canRegister" class="w-full" />
            <Hero id="main" tabindex="-1" :can-register="canRegister" class="flex-1" />
        </div>
        <main>
            <Flow />
            <Demo />
            <Story />
            <Facts />
            <Closing :can-register="canRegister" />
        </main>
        <Footer :can-login="canLogin" />
    </div>
</template>
