<script setup lang="ts">
import Icon from '@/Components/Run/Icon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { computed, ref, useTemplateRef, watch } from 'vue';

const props = defineProps<{ screenshots: App.Data.Runs.ScreenshotData[]; steps: App.Data.Runs.RunStepData[] }>();
const current = defineModel<string | null>({ required: true });

const dialog = useTemplateRef<HTMLDialogElement>('dialog');
const index = computed(() => props.screenshots.findIndex((shot) => shot.name === current.value));
const shot = computed(() => props.screenshots[index.value]);
const captions = computed(() => props.steps.filter((step) => step.screenshot === current.value));

watch(
    () => shot.value !== undefined,
    (open) => (open ? dialog.value?.showModal() : dialog.value?.close()),
    { flush: 'post' },
);

const move = (by: number) => {
    const next = props.screenshots[(index.value + by + props.screenshots.length) % props.screenshots.length];

    current.value = next?.name ?? null;
};

const start = ref<{ x: number; y: number } | null>(null);
const press = (event: PointerEvent) => (start.value = event.isPrimary ? { x: event.clientX, y: event.clientY } : null);
const release = (event: PointerEvent) => {
    const x = event.clientX - (start.value?.x ?? event.clientX);
    const y = event.clientY - (start.value?.y ?? event.clientY);

    if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y)) {
        move(x < 0 ? 1 : -1);
    }

    start.value = null;
};
</script>

<template>
    <dialog
        ref="dialog"
        class="bg-card text-ink m-auto h-[calc(100dvh-1rem)] max-h-none w-[calc(100vw-1rem)] max-w-6xl rounded-xl p-0 backdrop:bg-black/80"
        aria-label="Screenshot viewer"
        @close="current = null"
        @keydown.left.prevent="move(-1)"
        @keydown.right.prevent="move(1)"
        @click.self="current = null"
    >
        <div v-if="shot" class="flex h-full flex-col">
            <div class="border-line flex items-center justify-between gap-3 border-b px-3 py-2">
                <p class="text-ink-soft min-w-0 truncate text-xs" aria-live="polite">{{ index + 1 }} of {{ screenshots.length }} · {{ shot.name }}</p>
                <div class="flex shrink-0 items-center gap-2">
                    <a :href="shot.url" target="_blank" rel="noreferrer" class="text-brand text-xs font-semibold">Full size</a>
                    <button type="button" class="btn-secondary !p-2" aria-label="Close" autofocus @click="current = null">
                        <Icon name="cross" />
                    </button>
                </div>
            </div>
            <div class="bg-ink min-h-0 flex-1 touch-pan-y p-2" @pointerdown="press" @pointerup="release" @pointercancel="start = null">
                <img :src="shot.url" :alt="captions[0]?.title ?? shot.name" class="h-full w-full object-contain select-none" draggable="false" />
            </div>
            <div class="border-line flex items-start gap-3 border-t px-3 py-2">
                <button type="button" class="btn-secondary !p-2" aria-label="Previous screenshot" @click="move(-1)"><Icon name="left" /></button>
                <div class="max-h-28 min-w-0 flex-1 overflow-y-auto text-sm [overflow-wrap:anywhere]">
                    <div v-for="step in captions" :key="step.title">
                        <p class="flex flex-wrap items-center gap-2 font-semibold">{{ step.title }} <StatusBadge :status="step.status" /></p>
                        <p class="text-ink-soft text-xs">{{ step.detail }}</p>
                    </div>
                    <p v-if="!captions.length" class="text-ink-soft">Taken during the run, not tied to a step.</p>
                </div>
                <button type="button" class="btn-secondary !p-2" aria-label="Next screenshot" @click="move(1)"><Icon name="right" /></button>
            </div>
        </div>
    </dialog>
</template>
