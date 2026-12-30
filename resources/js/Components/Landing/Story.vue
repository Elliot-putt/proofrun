<script setup lang="ts">
import PinScene from '@/Components/Landing/PinScene.vue';
import Slab from '@/Components/Landing/Slab.vue';
import StoryTile from '@/Components/Landing/StoryTile.vue';
import { story } from '@/landing/story';
import { useElementSize } from '@vueuse/core';
import { computed, ref } from 'vue';

const stage = ref<HTMLElement | null>(null);
const { width, height } = useElementSize(stage);
const scale = computed(() => (width.value ? Math.min(1.05, width.value / 660, height.value / 440) : 0.8));

const activeAt = (progress: number) => Math.min(story.length - 1, Math.floor(progress * story.length));
</script>

<template>
    <section class="bg-card">
        <PinScene v-slot="{ progress, seek }" :hold="220" tone="bg-card" class="story-pinned">
            <div class="mx-auto grid w-full max-w-6xl grid-cols-[22rem_1fr] items-center gap-8 px-6">
                <div>
                    <h2 class="text-4xl font-bold">What happens between merge and passed</h2>
                    <ol class="relative mt-8 h-52">
                        <li
                            v-for="(step, index) in story"
                            :key="step.title"
                            class="story-copy"
                            :class="{ 'is-active': activeAt(progress) === index }"
                        >
                            <p class="text-brand font-mono text-sm">{{ index + 1 }} / {{ story.length }}</p>
                            <h3 class="font-display mt-1 text-2xl font-bold">{{ step.title }}</h3>
                            <p class="text-ink-soft mt-3 text-lg">
                                {{ step.before }}<mark class="story-mark">{{ step.phrase }}</mark
                                >{{ step.after }}
                            </p>
                        </li>
                    </ol>
                    <div class="mt-4 flex gap-1">
                        <button
                            v-for="(step, index) in story"
                            :key="step.title"
                            type="button"
                            class="story-dot"
                            :aria-label="step.title"
                            :aria-current="activeAt(progress) === index ? 'step' : undefined"
                            @click="seek((index + 0.5) / story.length)"
                        ></button>
                    </div>
                </div>
                <div ref="stage" class="story-stage" aria-hidden="true">
                    <div class="story-iso" :style="{ '--scale': scale }">
                        <div
                            v-for="(step, index) in story"
                            :key="step.title"
                            class="story-piece"
                            :class="[`story-piece-${index}`, { 'is-built': index <= activeAt(progress), 'is-active': index === activeAt(progress) }]"
                        >
                            <Slab :depth="18"><StoryTile :index="index" /></Slab>
                        </div>
                    </div>
                </div>
            </div>
        </PinScene>

        <div class="story-stacked mx-auto max-w-2xl px-4 py-20 sm:px-6">
            <h2 class="text-3xl font-bold sm:text-4xl">What happens between merge and passed</h2>
            <ol class="mt-10 space-y-6">
                <li
                    v-for="(step, index) in story"
                    :key="step.title"
                    class="border-line bg-paper grid gap-5 rounded-xl border p-5 sm:grid-cols-[1fr_13rem]"
                >
                    <div>
                        <p class="text-brand font-mono text-sm">{{ index + 1 }} / {{ story.length }}</p>
                        <h3 class="font-display mt-1 text-xl font-bold">{{ step.title }}</h3>
                        <p class="text-ink-soft mt-2">
                            {{ step.before }}<mark class="highlight text-ink bg-transparent">{{ step.phrase }}</mark
                            >{{ step.after }}
                        </p>
                    </div>
                    <div class="story-static" aria-hidden="true"><StoryTile :index="index" /></div>
                </li>
            </ol>
        </div>
    </section>
</template>
