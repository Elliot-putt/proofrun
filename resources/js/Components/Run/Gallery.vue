<script setup lang="ts">
const props = defineProps<{ screenshots: App.Data.Runs.ScreenshotData[]; steps: App.Data.Runs.RunStepData[] }>();
const emit = defineEmits<{ view: [name: string] }>();

const caption = (name: string) => props.steps.find((step) => step.screenshot === name)?.title ?? name;
</script>

<template>
    <section class="run-card p-4 sm:p-6" aria-labelledby="screenshots">
        <h2 id="screenshots" class="text-2xl font-bold sm:text-3xl">
            <span class="highlight">Screenshots ({{ screenshots.length }})</span>
        </h2>
        <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-4">
            <li v-for="shot in screenshots" :key="shot.name" class="min-w-0">
                <button type="button" class="group block w-full text-left" @click="emit('view', shot.name)">
                    <img
                        :src="shot.url"
                        alt=""
                        loading="lazy"
                        class="border-line bg-sunk group-hover:border-brand aspect-[16/10] w-full rounded-md border object-cover object-top"
                    />
                    <span class="text-ink-soft mt-1 line-clamp-2 text-xs [overflow-wrap:anywhere]">{{ caption(shot.name) }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>
