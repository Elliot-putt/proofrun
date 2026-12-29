<script setup lang="ts">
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

        <p v-if="projects.length === 0" class="card text-sm text-gray-600">
            No projects yet. A project links a repository to the site you want tested.
        </p>

        <div class="grid gap-4 md:grid-cols-2">
            <Link v-for="project in projects" :key="project.id" :href="route('projects.show', project.id)" class="card hover:border-gray-400">
                <h2 class="card-title">{{ project.name }}</h2>
                <p class="hint">{{ project.repository }} → {{ project.branch }}</p>
                <p class="mt-2 text-xs text-gray-500">{{ project.runs }} runs{{ project.enabled ? '' : ' · paused' }}</p>
            </Link>
        </div>
    </AuthenticatedLayout>
</template>
