<script setup lang="ts">
import Folded from '@/Components/Run/Folded.vue';
import Icon from '@/Components/Run/Icon.vue';
import Markdown from '@/Components/Run/Markdown';
import type { IconName } from '@/utils/icons';
import { asText, describeAction, elapsed, failed, screenshotOf, withoutVerdict } from '@/utils/transcript';
import { computed } from 'vue';

const props = defineProps<{ event: App.Data.Runs.RunEventData; startedAt: string; screenshots: App.Data.Runs.ScreenshotData[] }>();
const emit = defineEmits<{ view: [name: string] }>();

const roles: Record<string, { label: string; icon: IconName; badge: string; bubble: string }> = {
    system: { label: 'System rules', icon: 'rules', badge: 'bg-sunk text-ink-soft', bubble: 'border-line border-dashed' },
    prompt: { label: 'Task', icon: 'task', badge: 'bg-waiting-tint text-waiting', bubble: 'border-line bg-waiting-tint/40' },
    thinking: { label: 'Model thinking', icon: 'thought', badge: 'bg-sunk text-ink-soft', bubble: 'border-line border-dashed' },
    assistant: { label: 'Model', icon: 'model', badge: 'bg-brand text-card', bubble: 'border-brand/20 bg-brand-tint/50' },
    error: { label: 'Error', icon: 'error', badge: 'bg-fail-tint text-fail', bubble: 'border-fail/40 bg-fail-tint' },
};

const role = computed(() => roles[props.event.kind] ?? { ...roles.system, label: props.event.kind });
const action = computed(() => (props.event.kind === 'tool' ? describeAction(props.event) : null));
const input = computed(() => asText(props.event.input));
const output = computed(() => asText(props.event.output));
const text = computed(() => (props.event.kind === 'assistant' ? withoutVerdict(asText(props.event.text)) : asText(props.event.text)));
const shot = computed(() => {
    const name = screenshotOf(props.event);

    return props.screenshots.find((item) => item.name === name);
});
const time = computed(() => elapsed(props.startedAt, props.event.at));
const tokens = computed(() => ({
    input: (Number(props.event.input ?? 0) + Number(props.event.cached ?? 0)).toLocaleString('en-GB'),
    output: (Number(props.event.output ?? 0) + Number(props.event.reasoning ?? 0)).toLocaleString('en-GB'),
}));
</script>

<template>
    <p v-if="event.kind === 'usage'" class="text-ink-soft flex items-center gap-2 pl-10 text-xs">
        <Icon name="usage" />
        <span>Usage · {{ tokens.input }} tokens in · {{ tokens.output }} out</span>
    </p>

    <div v-else class="flex gap-2 sm:gap-3">
        <span
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
            :class="action ? (failed(event) ? 'bg-fail-tint text-fail' : 'border-line bg-paper text-ink-soft border') : role.badge"
        >
            <Icon :name="action ? action.icon : role.icon" />
        </span>

        <div v-if="action" class="min-w-0 flex-1">
            <details class="group rounded-lg border" :class="failed(event) ? 'border-fail/40 bg-fail-tint' : 'border-line bg-card'">
                <summary class="flex cursor-pointer list-none items-center gap-2 px-3 py-1.5 [&::-webkit-details-marker]:hidden">
                    <span class="min-w-0 flex-1 text-sm [overflow-wrap:anywhere]">
                        <span class="sr-only">Browser action: </span>{{ action.title }}
                    </span>
                    <span class="text-ink-soft shrink-0 text-xs tabular-nums">{{ time }}</span>
                    <Icon name="chevron" class="text-ink-soft group-open:rotate-180" />
                </summary>
                <div class="border-line space-y-2 border-t px-3 py-2">
                    <p class="text-ink-soft text-xs [overflow-wrap:anywhere]">
                        {{ event.tool }}<template v-if="event.ms"> · took {{ (Number(event.ms) / 1000).toFixed(1) }}s</template>
                    </p>
                    <template
                        v-for="part in [
                            { label: 'Sent', value: input },
                            { label: 'Result', value: output },
                        ]"
                        :key="part.label"
                    >
                        <div v-if="part.value && part.value !== '{}'">
                            <p class="eyebrow">{{ part.label }}</p>
                            <pre
                                class="bg-sunk mt-1 max-h-60 overflow-auto rounded-md p-2 font-mono text-xs break-all whitespace-pre-wrap"
                                tabindex="0"
                                >{{ part.value }}</pre>
                        </div>
                    </template>
                </div>
            </details>
            <button v-if="shot" type="button" class="mt-2 block w-40 max-w-full" :aria-label="`View ${shot.name}`" @click="emit('view', shot.name)">
                <img :src="shot.url" alt="" loading="lazy" class="border-line aspect-[16/10] w-full rounded-md border object-cover object-top" />
            </button>
        </div>

        <div v-else class="min-w-0 flex-1 rounded-xl border px-3 py-2" :class="role.bubble">
            <p class="flex items-baseline justify-between gap-3 text-xs">
                <span class="font-semibold">{{ role.label }}</span>
                <span class="text-ink-soft shrink-0 tabular-nums">{{ time }}</span>
            </p>
            <details v-if="event.kind === 'system' || event.kind === 'prompt' || event.kind === 'thinking'" class="group mt-1">
                <summary class="text-brand cursor-pointer text-xs font-semibold">
                    <span class="group-open:hidden">Show</span><span class="hidden group-open:inline">Hide</span>
                </summary>
                <Markdown :source="text" class="mt-2" />
            </details>
            <p v-else-if="event.kind === 'error'" class="text-fail mt-1 text-sm [overflow-wrap:anywhere] whitespace-pre-wrap">{{ text }}</p>
            <Folded v-else-if="text" :text="text" class="mt-1"><Markdown :source="text" /></Folded>
            <p v-else class="text-ink-soft mt-1 text-sm">Reported the result shown at the top of this page.</p>
        </div>
    </div>
</template>
