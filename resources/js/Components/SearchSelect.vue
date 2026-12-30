<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { computed, nextTick, ref, useId, watch } from 'vue';

export interface Option {
    value: string;
    label: string;
    hint?: string;
    icon?: string;
}

const props = withDefaults(
    defineProps<{
        options: Option[];
        label: string;
        placeholder?: string;
        error?: string;
        loading?: boolean;
        allowCustom?: boolean;
        pageSize?: number;
    }>(),
    { placeholder: 'Choose one', loading: false, allowCustom: false, pageSize: 50 },
);

const model = defineModel<string>({ required: true });

const id = useId();
const open = ref(false);
const query = ref('');
const page = ref(0);
const active = ref(0);
const search = ref<HTMLInputElement>();
const button = ref<HTMLButtonElement>();
const list = ref<HTMLUListElement>();

const matches = computed(() => {
    const words = query.value.toLowerCase().split(/\s+/).filter(Boolean);

    return props.options.filter((option) => words.every((word) => `${option.label} ${option.value}`.toLowerCase().includes(word)));
});
const custom = computed(() => {
    const text = query.value.trim();

    return props.allowCustom && text !== '' && !props.options.some((option) => option.value === text)
        ? { value: text, label: `Use “${text}”` }
        : null;
});
const pages = computed(() => Math.max(1, Math.ceil(matches.value.length / props.pageSize)));
const visible = computed<Option[]>(() => {
    const slice = matches.value.slice(page.value * props.pageSize, (page.value + 1) * props.pageSize);

    return custom.value ? [...slice, custom.value] : slice;
});
const current = computed(() => props.options.find((option) => option.value === model.value));
const selected = computed(() => current.value?.label ?? model.value);

watch([query, () => props.options], () => {
    page.value = 0;
    active.value = 0;
});

const show = async () => {
    open.value = true;
    query.value = '';
    await nextTick();
    search.value?.focus();
};

const close = (refocus = true) => {
    open.value = false;

    if (refocus) {
        button.value?.focus();
    }
};

const choose = (option: Option | undefined) => {
    if (option) {
        model.value = option.value;
        close();
    }
};

const move = async (step: number) => {
    active.value = Math.max(0, Math.min(active.value + step, visible.value.length - 1));
    await nextTick();
    list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' });
};

const turn = (step: number) => {
    page.value += step;
    active.value = 0;
    list.value?.scrollTo({ top: 0 });
};

const leave = (event: FocusEvent) => {
    if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) {
        close(false);
    }
};
</script>

<template>
    <div class="relative" @focusout="leave">
        <span :id="`${id}-label`" class="field-label">{{ label }}</span>

        <button
            ref="button"
            type="button"
            class="field bg-card flex items-center justify-between gap-3 border px-3 py-2 text-left font-normal"
            aria-haspopup="listbox"
            :aria-expanded="open"
            :aria-labelledby="`${id}-label ${id}-value`"
            @click="open ? close() : show()"
            @keydown.down.prevent="show"
        >
            <span class="flex min-w-0 items-center gap-2">
                <ProviderIcon v-if="current?.icon" :name="current.icon" />
                <span :id="`${id}-value`" class="truncate" :class="selected ? 'text-ink' : 'text-gray-500'">
                    {{ selected || (loading ? 'Loading…' : placeholder) }}
                </span>
            </span>
            <span aria-hidden="true" class="text-edge">▾</span>
        </button>

        <div v-if="open" class="border-line bg-card absolute z-20 mt-1 w-full overflow-hidden rounded-md border shadow-lg">
            <input
                ref="search"
                v-model="query"
                type="text"
                role="combobox"
                class="border-line focus:border-line block w-full border-0 border-b text-sm focus:ring-0"
                :placeholder="allowCustom ? 'Search or type your own' : 'Search'"
                aria-label="Search"
                aria-expanded="true"
                :aria-controls="`${id}-list`"
                :aria-activedescendant="visible.length ? `${id}-${active}` : undefined"
                autocomplete="off"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.enter.prevent="choose(visible[active])"
                @keydown.esc.prevent="close()"
            />

            <p v-if="loading" class="px-3 py-3 text-sm text-gray-500">Loading…</p>
            <p v-else-if="!visible.length" class="px-3 py-3 text-sm text-gray-500">Nothing matches.</p>

            <ul v-show="visible.length && !loading" :id="`${id}-list`" ref="list" role="listbox" class="max-h-72 overflow-y-auto">
                <li
                    v-for="(option, index) in visible"
                    :id="`${id}-${index}`"
                    :key="option.value"
                    role="option"
                    :aria-selected="option.value === model"
                    class="text-ink flex cursor-pointer items-center justify-between gap-3 px-3 py-2 text-sm font-normal"
                    :class="{ 'bg-sunk': index === active, 'font-semibold': option.value === model }"
                    @mousedown.prevent="choose(option)"
                    @mousemove="active = index"
                >
                    <span class="flex min-w-0 items-center gap-2">
                        <ProviderIcon v-if="option.icon" :name="option.icon" />
                        <span class="truncate">{{ option.label }}</span>
                    </span>
                    <span v-if="option.hint" class="shrink-0 text-xs text-gray-500">{{ option.hint }}</span>
                </li>
            </ul>

            <div v-if="!loading && options.length" class="border-line text-ink-soft flex items-center justify-between border-t px-3 py-2 text-xs">
                <span>{{ matches.length }} of {{ options.length }}</span>
                <span v-if="pages > 1" class="flex items-center gap-3">
                    <button type="button" class="font-medium disabled:opacity-40" :disabled="page === 0" @click="turn(-1)">Previous</button>
                    <span>Page {{ page + 1 }} of {{ pages }}</span>
                    <button type="button" class="font-medium disabled:opacity-40" :disabled="page + 1 >= pages" @click="turn(1)">Next</button>
                </span>
            </div>
        </div>

        <InputError :message="error" />
    </div>
</template>
