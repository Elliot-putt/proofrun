<script setup lang="ts">
import { money } from '@/utils/money';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    projects: App.Data.Projects.ProjectListItemData[];
    costs: Record<string, App.Data.Costs.CostData>;
    readiness: Record<string, App.Data.Projects.ReadinessCheckData[]>;
}>();

const missing = (checks: App.Data.Projects.ReadinessCheckData[], required: boolean) =>
    checks.filter((check) => !check.done && check.required === required);
</script>

<template>
    <Head title="Projects" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="page-title">Projects</h1>
                <Link :href="route('projects.create')" class="btn-primary">New project</Link>
            </div>
        </template>

        <div v-if="projects.length === 0" class="card text-center">
            <p class="text-ink-soft text-sm">No projects yet. A project links a repository to the site you want tested.</p>
            <Link :href="route('projects.create')" class="btn-primary mt-4">Create your first project</Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Link
                v-for="project in projects"
                :key="project.id"
                :href="route('projects.show', project.id)"
                class="run-card hover:border-brand block p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-display text-2xl font-bold">{{ project.name }}</h2>
                    <span v-if="missing(readiness[project.id], true).length" class="bg-fail-tint text-fail rounded-full px-3 py-1 text-xs font-bold"
                        >Can’t test fully yet</span
                    >
                    <span v-else class="bg-pass-tint text-pass rounded-full px-3 py-1 text-xs font-bold">Ready to test</span>
                </div>
                <p class="hint flex items-center gap-2">
                    <ProviderIcon name="github" />
                    <span class="truncate">{{ project.repository }} → {{ project.branch }}</span>
                </p>
                <p class="mt-2 text-xs text-gray-500">
                    {{ project.runs }} runs · AI est. {{ money(costs[project.id] ?? null) }}{{ project.enabled ? '' : ' · paused' }}
                </p>
                <ul v-if="missing(readiness[project.id], true).length" class="mt-3 flex flex-wrap gap-2" aria-label="Missing">
                    <li
                        v-for="check in missing(readiness[project.id], true)"
                        :key="check.key"
                        class="border-fail/40 text-fail rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                    >
                        Missing {{ check.label.toLowerCase().replace('ai ', 'AI ') }}
                    </li>
                </ul>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
