<script setup lang="ts">
import StepMark from '@/Components/Run/StepMark.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

defineProps<{ steps: App.Data.Runs.RunStepData[]; screenshots: App.Data.Runs.ScreenshotData[] }>();
const emit = defineEmits<{ view: [name: string] }>();
</script>

<template>
    <section class="card !p-4 sm:!p-6" aria-labelledby="steps">
        <h2 id="steps" class="card-title">What was checked</h2>
        <ol class="divide-sunk mt-2 divide-y">
            <li v-for="(step, index) in steps" :id="`step-${index}`" :key="index" tabindex="-1" class="flex scroll-mt-4 gap-3 py-3">
                <StepMark :status="step.status" />
                <div class="min-w-0 flex-1 [overflow-wrap:anywhere]">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 class="text-sm font-semibold">{{ step.title }}</h3>
                        <StatusBadge :status="step.status" />
                    </div>
                    <p class="hint">{{ step.detail }}</p>
                    <template v-for="shot in screenshots.filter((item) => item.name === step.screenshot)" :key="shot.name">
                        <button
                            type="button"
                            class="mt-2 block w-40 max-w-full"
                            :aria-label="`View screenshot for ${step.title}`"
                            @click="emit('view', shot.name)"
                        >
                            <img
                                :src="shot.url"
                                alt=""
                                loading="lazy"
                                class="border-line aspect-[16/10] w-full rounded-md border object-cover object-top"
                            />
                        </button>
                    </template>
                </div>
            </li>
        </ol>
    </section>
</template>
