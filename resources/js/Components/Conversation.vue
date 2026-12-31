<script setup lang="ts">
import TranscriptEntry from '@/Components/Run/TranscriptEntry.vue';
import { asText, describeAction, failed, withoutVerdict } from '@/utils/transcript';
import { computed, ref } from 'vue';

type RunEvent = App.Data.Runs.RunEventData;

const props = defineProps<{
    events: RunEvent[];
    finished: boolean;
    download: string;
    startedAt: string;
    screenshots: App.Data.Runs.ScreenshotData[];
}>();
const emit = defineEmits<{ view: [name: string] }>();

const filters = [
    { key: 'all', label: 'Everything', matches: () => true },
    { key: 'talk', label: 'Model', matches: (event: RunEvent) => event.kind === 'assistant' || event.kind === 'thinking' },
    { key: 'tool', label: 'Browser actions', matches: (event: RunEvent) => event.kind === 'tool' },
    { key: 'error', label: 'Errors', matches: failed },
];
const filter = ref(filters[0]);
const search = ref('');

const searchable = (event: RunEvent) =>
    [
        event.kind === 'tool' ? describeAction(event).title : '',
        event.kind === 'assistant' ? withoutVerdict(asText(event.text)) : event.text,
        event.tool,
        asText(event.input),
        asText(event.output),
    ]
        .join(' ')
        .toLowerCase();

const shown = computed(() => {
    const needle = search.value.trim().toLowerCase();

    return props.events.filter((event) => filter.value.matches(event) && (!needle || (event.kind !== 'usage' && searchable(event).includes(needle))));
});

const usage = computed(() =>
    props.events
        .filter((event) => event.kind === 'usage')
        .reduce(
            (sum, event) => ({
                turns: sum.turns + 1,
                input: sum.input + Number(event.input ?? 0) + Number(event.cached ?? 0),
                output: sum.output + Number(event.output ?? 0) + Number(event.reasoning ?? 0),
            }),
            { turns: 0, input: 0, output: 0 },
        ),
);
</script>

<template>
    <section class="run-card p-4 sm:p-6" aria-labelledby="conversation">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="conversation" class="text-2xl font-bold sm:text-3xl"><span class="highlight">Conversation with the model</span></h2>
            <a v-if="events.length" :href="download" class="btn-secondary btn-sm">Download JSON</a>
        </div>
        <p v-if="!events.length" class="hint">{{ finished ? 'No conversation was recorded for this run.' : 'Waiting for the model to start…' }}</p>
        <template v-else>
            <p v-if="usage.turns" class="hint">
                {{ usage.turns }} model turns · {{ usage.input.toLocaleString('en-GB') }} tokens in · {{ usage.output.toLocaleString('en-GB') }} out
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button
                    v-for="option in filters"
                    :key="option.key"
                    type="button"
                    class="rounded-full px-3 py-1.5 text-xs font-semibold"
                    :class="filter.key === option.key ? 'bg-brand text-card' : 'bg-sunk text-ink-soft'"
                    :aria-pressed="filter.key === option.key"
                    @click="filter = option"
                >
                    {{ option.label }}
                </button>
                <input
                    v-model="search"
                    type="search"
                    class="field !mt-0 !py-1.5 sm:!ml-auto sm:!w-56"
                    placeholder="Search the conversation"
                    aria-label="Search the conversation"
                />
            </div>
            <p v-if="!shown.length" class="hint mt-4">Nothing matches.</p>
            <ol v-else class="mt-4 space-y-3">
                <li v-for="event in shown" :key="event.seq">
                    <TranscriptEntry :event="event" :started-at="startedAt" :screenshots="screenshots" @view="emit('view', $event)" />
                </li>
            </ol>
            <p v-if="!finished" class="hint mt-4" role="status">The model is still working…</p>
        </template>
    </section>
</template>
