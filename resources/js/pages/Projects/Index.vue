<script setup lang="ts">
import { money } from '@/utils/money';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    projects: App.Data.Projects.ProjectListItemData[];
    costs: Record<string, App.Data.Costs.CostData>;
}>();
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
            <Link v-for="project in projects" :key="project.id" :href="route('projects.show', project.id)" class="card hover:border-edge">
                <h2 class="card-title">{{ project.name }}</h2>
                <p class="hint flex items-center gap-2">
                    <ProviderIcon name="github" />
                    <span class="truncate">{{ project.repository }} → {{ project.branch }}</span>
                </p>
                <p class="mt-2 text-xs text-gray-500">
                    {{ project.runs }} runs · AI est. {{ money(costs[project.id] ?? null) }}{{ project.enabled ? '' : ' · paused' }}
                </p>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
