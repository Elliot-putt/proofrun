<script setup lang="ts">
import { money } from '@/utils/money';
import { ago, duration, runName } from '@/utils/format';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    runs: {
        data: App.Data.Runs.RunSummaryData[];
        total: number;
        from: number | null;
        to: number | null;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: App.Data.Runs.RunFiltersData;
    projects: App.Data.Runs.ProjectReferenceData[];
}>();

const statuses = [
    { value: '', label: 'All' },
    { value: 'passed', label: 'Passed' },
    { value: 'failed', label: 'Failed' },
    { value: 'untested', label: 'Could not test' },
    { value: 'running', label: 'Testing' },
    { value: 'queued', label: 'Queued' },
    { value: 'awaiting_deploy', label: 'Not deployed' },
];

const apply = (changes: Record<string, string | undefined>) => {
    const query = Object.fromEntries(Object.entries({ ...props.filters, ...changes }).filter(([, value]) => value));

    router.get(route('runs.index'), query, { preserveState: true, preserveScroll: true, replace: true });
};

const search = ref(props.filters.q ?? '');
let timer: ReturnType<typeof setTimeout>;

watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => value !== (props.filters.q ?? '') && apply({ q: value }), 300);
});
onBeforeUnmount(() => clearTimeout(timer));

const hourLabel = computed(() => (props.filters.hour ? new Date(props.filters.hour).toLocaleString() : null));
const filtered = computed(() => Object.values(props.filters).some(Boolean));
const value = (event: Event) => (event.target as HTMLSelectElement).value;
</script>

<template>
    <Head title="Runs" />

    <AuthenticatedLayout wide>
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h1 class="text-3xl font-bold"><span class="highlight">Runs</span></h1>
            <p class="text-ink-soft text-sm">{{ runs.total }} {{ runs.total === 1 ? 'run' : 'runs' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="status in statuses"
                :key="status.value"
                type="button"
                class="rounded-full px-3 py-1.5 text-sm font-semibold"
                :class="(filters.status ?? '') === status.value ? 'bg-brand text-card' : 'bg-card border-line text-ink-soft border'"
                :aria-pressed="(filters.status ?? '') === status.value"
                @click="apply({ status: status.value })"
            >
                {{ status.label }}
            </button>
            <span class="hidden flex-1 lg:block"></span>
            <input v-model="search" type="search" class="field !mt-0 sm:!w-64" placeholder="Search title, PR or reason" aria-label="Search runs" />
            <select :value="filters.project ?? ''" class="field !mt-0 sm:!w-48" aria-label="Project" @change="apply({ project: value($event) })">
                <option value="">All projects</option>
                <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.name }}</option>
            </select>
            <select :value="filters.since ?? ''" class="field !mt-0 sm:!w-40" aria-label="Period" @change="apply({ since: value($event) })">
                <option value="">All time</option>
                <option value="24h">Last 24 hours</option>
                <option value="7d">Last 7 days</option>
                <option value="30d">Last 30 days</option>
            </select>
        </div>

        <div v-if="filtered" class="flex flex-wrap items-center gap-2 text-sm">
            <span v-if="hourLabel" class="bg-sunk rounded-full px-3 py-1">Finished in the hour from {{ hourLabel }}</span>
            <span v-if="filters.pr" class="bg-sunk rounded-full px-3 py-1">Pull requests only</span>
            <Link :href="route('runs.index')" class="text-brand underline">Clear filters</Link>
        </div>

        <div class="dash-list tone-brand !p-0">
            <ul class="divide-line divide-y md:hidden">
                <li v-for="run in runs.data" :key="run.id">
                    <Link :href="route('runs.show', run.id)" class="hover:bg-sunk block px-4 py-3">
                        <span class="flex items-start justify-between gap-3">
                            <span class="min-w-0 truncate text-sm font-semibold">{{ runName(run) }}</span>
                            <StatusBadge :status="run.status" :label="run.statusLabel" />
                        </span>
                        <span class="text-ink-soft mt-1 block text-xs">
                            {{ run.project.name }} · {{ ago(run.createdAt) }} · {{ duration(run.seconds) }} · AI est. {{ money(run.cost) }}
                        </span>
                        <span v-if="run.reason" class="text-ink-soft mt-1 line-clamp-2 text-xs break-words">{{ run.reason }}</span>
                    </Link>
                </li>
            </ul>
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="text-ink-soft text-xs tracking-wider uppercase">
                        <tr>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Run</th>
                            <th class="px-4 py-3">Project</th>
                            <th class="px-4 py-3">What happened</th>
                            <th class="px-4 py-3">Started by</th>
                            <th class="px-4 py-3 text-right">Took</th>
                            <th class="px-4 py-3 text-right">AI cost (est.)</th>
                            <th class="px-4 py-3 text-right">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="run in runs.data"
                            :key="run.id"
                            class="border-line hover:bg-sunk cursor-pointer border-t"
                            @click="router.visit(route('runs.show', run.id))"
                        >
                            <td class="px-4 py-2.5"><StatusBadge :status="run.status" :label="run.statusLabel" /></td>
                            <td class="max-w-72 truncate px-4 py-2.5 font-semibold">
                                <Link :href="route('runs.show', run.id)" class="hover:underline" @click.stop>{{ runName(run) }}</Link>
                            </td>
                            <td class="text-ink-soft px-4 py-2.5 whitespace-nowrap">{{ run.project.name }}</td>
                            <td class="text-ink-soft max-w-md truncate px-4 py-2.5" :title="run.reason ?? ''">{{ run.reason ?? '—' }}</td>
                            <td class="text-ink-soft px-4 py-2.5">{{ run.trigger }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{{ duration(run.seconds) }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{{ money(run.cost) }}</td>
                            <td class="text-ink-soft px-4 py-2.5 text-right whitespace-nowrap">{{ ago(run.createdAt) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-if="!runs.data.length" class="text-ink-soft p-8 text-center text-sm">No runs match these filters.</p>
        </div>

        <nav v-if="runs.prev_page_url || runs.next_page_url" class="flex items-center justify-between text-sm" aria-label="Pages">
            <span class="text-ink-soft">{{ runs.from }} to {{ runs.to }} of {{ runs.total }}</span>
            <span class="flex gap-2">
                <Link v-if="runs.prev_page_url" :href="runs.prev_page_url" class="btn-secondary">Previous</Link>
                <Link v-if="runs.next_page_url" :href="runs.next_page_url" class="btn-secondary">Next</Link>
            </span>
        </nav>
    </AuthenticatedLayout>
</template>
