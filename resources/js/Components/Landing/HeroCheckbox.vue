<script setup lang="ts">
import Slab from '@/Components/Landing/Slab.vue';
import { prefersReducedMotion } from '@/composables/landing/motion';
import { useEventListener } from '@vueuse/core';
import { onMounted, ref } from 'vue';

const links = ['M8 -40C60 -92 140 -84 190 -16', 'M244 14C268 46 250 84 204 98', 'M14 130C-44 130 -60 176 -34 214'];

defineProps<{ spin?: number }>();

const stage = ref<HTMLElement | null>(null);
const tilt = ref({ x: 0, y: 0 });
const fine = ref(false);

onMounted(() => (fine.value = window.matchMedia('(pointer: fine)').matches && !prefersReducedMotion()));

const clamp = (value: number) => Math.max(-8, Math.min(8, value));

useEventListener('pointermove', (event: PointerEvent) => {
    if (!fine.value || !stage.value) {
        return;
    }

    const box = stage.value.getBoundingClientRect();
    tilt.value = {
        x: clamp(-(event.clientY - box.top - box.height / 2) / 40),
        y: clamp((event.clientX - box.left - box.width / 2) / 50),
    };
});
</script>

<template>
    <div ref="stage" class="hero-stage" aria-hidden="true">
        <div class="hero-shadow"></div>
        <div class="hero-tilt" :style="{ transform: `rotateX(${14 + tilt.x}deg) rotateY(${-18 + tilt.y + (spin ?? 0)}deg)` }">
            <div class="hero-drop">
                <Slab :depth="34" class="hero-box">
                    <div class="hero-fill"></div>
                    <svg viewBox="0 0 220 220" class="hero-tick">
                        <path class="hero-swipe" d="M36 178C78 166 126 164 188 171" pathLength="1" />
                        <path class="hero-stroke" d="M48 104L91 146C112 108 138 80 178 56" pathLength="1" />
                        <path class="hero-stroke hero-stroke-head" d="M132 52L179 54L176 100" pathLength="1" />
                    </svg>
                </Slab>
            </div>
            <svg class="hero-links" viewBox="0 0 200 200">
                <g v-for="(path, index) in links" :key="path" :style="{ '--step': index }">
                    <path class="hero-link" :d="path" />
                    <path class="hero-pulse" :d="path" pathLength="100" />
                </g>
            </svg>
            <div class="hero-chip hero-chip-a">
                <Slab :depth="10"><span class="font-mono">#128</span></Slab>
            </div>
            <div class="hero-chip hero-chip-b">
                <Slab :depth="10"><span class="bg-waiting h-2 w-2 rounded-full"></span>deployed</Slab>
            </div>
            <div class="hero-chip hero-chip-c">
                <Slab :depth="10"><span class="bg-pass h-2 w-2 rounded-full"></span>proofrun: passed</Slab>
            </div>
        </div>
    </div>
</template>
