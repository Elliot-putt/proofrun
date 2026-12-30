<script setup lang="ts">
import { computed, ref } from 'vue';

export interface TranscriptEvent {
    seq: number;
    at: string;
    kind: string;
    text?: string;
    tool?: string;
    status?: string;
    input?: string | number;
    output?: string | number;
    ms?: number;
    reasoning?: number;
    cached?: number;
    cost?: number;
}

const props = defineProps<{ events: TranscriptEvent[]; finished: boolean; download: string }>();

const filters = [
    { key: 'all', label: 'Everything' },
    { key: 'talk', label: 'What it said' },
    { key: 'tool', label: 'Browser actions' },
    { key: 'error', label: 'Errors' },
];
const filter = ref('all');
const search = ref('');

const failed = (event: TranscriptEvent) => event.kind === 'error' || event.status === 'error';
const shown = computed(() =>
    props.events.filter((event) => {
        if (event.kind === 'usage') {
            return false;
        }

        const matches = {
            all: true,
            talk: event.kind === 'assistant' || event.kind === 'thinking',
            tool: event.kind === 'tool',
            error: failed(event),
        }[filter.value];
        const needle = search.value.trim().toLowerCase();

        return matches && (!needle || [event.text, event.tool, event.input, event.output].join(' ').toLowerCase().includes(needle));
    }),
);
const usage = computed(() =>
    props.events
        .filter((event) => event.kind === 'usage')
        .reduce(
            (sum, event) => ({
                turns: sum.turns + 1,
                input: sum.input + Number(event.input ?? 0) + (event.cached ?? 0),
                output: sum.output + Number(event.output ?? 0) + (event.reasoning ?? 0),
                cost: sum.cost + (event.cost ?? 0),
            }),
            { turns: 0, input: 0, output: 0, cost: 0 },
        ),
);
const titles: Record<string, string> = {
    system: 'Rules given to the model',
    prompt: 'What it was asked to test',
    thinking: 'Thinking',
    assistant: 'Model',
    error: 'Error',
};
const folded = (event: TranscriptEvent) => ['system', 'prompt', 'thinking'].includes(event.kind);
const toolName = (name = '') => name.replace('playwright_browser_', '').replaceAll('_', ' ');
const clock = (iso: string) => new Date(iso).toLocaleTimeString();
</script>

<template>
    <section class="dash-list tone-brand min-w-0" aria-labelledby="conversation">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="conversation" class="text-2xl font-bold">Conversation with the model</h2>
            <a v-if="events.length" :href="download" class="btn-secondary !px-3 !py-1 !text-xs">Download JSON</a>
        </div>
        <p v-if="!events.length" class="text-ink-soft mt-4 text-sm">
            {{ finished ? 'No conversation was recorded for this run.' : 'Waiting for the model to start…' }}
        </p>
        <template v-else>
            <p v-if="usage.turns" class="text-ink-soft mt-2 text-sm">
                {{ usage.turns }} model turns · {{ usage.input.toLocaleString() }} tokens in · {{ usage.output.toLocaleString() }} out<template
                    v-if="usage.cost"
                >
                    · ${{ usage.cost.toFixed(4) }}</template
                >
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button
                    v-for="option in filters"
                    :key="option.key"
                    type="button"
                    class="rounded-full px-3 py-1 text-xs font-semibold"
                    :class="filter === option.key ? 'bg-brand text-card' : 'bg-sunk text-ink-soft'"
                    :aria-pressed="filter === option.key"
                    @click="filter = option.key"
                >
                    {{ option.label }}
                </button>
                <input v-model="search" type="search" class="field !mt-0 !w-56 !py-1" placeholder="Search the conversation" />
            </div>
            <p v-if="!shown.length" class="text-ink-soft mt-4 text-sm">Nothing matches.</p>
            <ol class="mt-4 max-h-[70vh] space-y-2 overflow-y-auto pr-1">
                <li v-for="event in shown" :key="event.seq">
                    <details
                        v-if="event.kind === 'tool'"
                        class="rounded-lg border"
                        :class="failed(event) ? 'border-fail bg-fail-tint' : 'border-line bg-paper'"
                        :open="failed(event)"
                    >
                        <summary class="flex cursor-pointer items-center gap-3 px-3 py-2 text-sm">
                            <span class="font-mono font-semibold">{{ toolName(event.tool) }}</span>
                            <span class="text-ink-soft min-w-0 flex-1 truncate font-mono text-xs">{{ event.input }}</span>
                            <span class="text-ink-soft shrink-0 text-xs">
                                <template v-if="failed(event)">failed · </template>{{ event.ms ? `${(event.ms / 1000).toFixed(1)}s · ` : ''
                                }}{{ clock(event.at) }}
                            </span>
                        </summary>
                        <div class="space-y-2 px-3 pb-3">
                            <template v-for="part in ['input', 'output'] as const" :key="part">
                                <div v-if="event[part]">
                                    <p class="text-ink-soft text-[0.65rem] font-semibold tracking-widest uppercase">{{ part }}</p>
                                    <pre class="bg-ink text-card mt-1 max-h-72 overflow-auto rounded-md p-3 text-xs whitespace-pre-wrap">{{
                                        event[part]
                                    }}</pre>
                                </div>
                            </template>
                        </div>
                    </details>
                    <details v-else-if="folded(event)" class="border-line rounded-lg border border-dashed px-3 py-2">
                        <summary class="text-ink-soft cursor-pointer text-sm font-semibold">{{ titles[event.kind] }}</summary>
                        <p class="mt-2 max-h-80 overflow-auto text-sm break-words whitespace-pre-wrap">{{ event.text }}</p>
                    </details>
                    <div v-else class="rounded-lg px-3 py-2" :class="failed(event) ? 'bg-fail-tint text-fail' : 'bg-brand-tint'">
                        <p class="text-ink-soft flex justify-between text-xs font-semibold">
                            <span>{{ titles[event.kind] ?? event.kind }}</span><span>{{ clock(event.at) }}</span>
                        </p>
                        <p class="mt-1 text-sm break-words whitespace-pre-wrap">{{ event.text }}</p>
                    </div>
                </li>
            </ol>
        </template>
    </section>
</template>
