<script setup lang="ts">
import ProviderIcon from '@/Components/ProviderIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ projects: { id: string; name: string; repository: string; branch: string; enabled: boolean; runs: number }[] }>();
</script>

<template>
    <Head title="Projects" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold text-gray-900">Projects</h1>
                <Link :href="route('projects.create')" class="btn-primary">New project</Link>
            </div>
        </template>

        <div v-if="projects.length === 0" class="card text-center">
            <p class="text-sm text-gray-600">No projects yet. A project links a repository to the site you want tested.</p>
            <Link :href="route('projects.create')" class="btn-primary mt-4">Create your first project</Link>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Link v-for="project in projects" :key="project.id" :href="route('projects.show', project.id)" class="card hover:border-gray-400">
                <h2 class="card-title">{{ project.name }}</h2>
                <p class="hint flex items-center gap-2">
                    <ProviderIcon name="github" />
                    <span class="truncate">{{ project.repository }} → {{ project.branch }}</span>
                </p>
                <p class="mt-2 text-xs text-gray-500">{{ project.runs }} runs{{ project.enabled ? '' : ' · paused' }}</p>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
