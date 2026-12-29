<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import ProjectFields from '@/Components/ProjectFields.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AiConnection } from '@/types/proofrun';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps<{
    repositories: { full_name: string; default_branch: string }[];
    repositoriesError: string | null;
    githubConnected: boolean;
    installUrl: string | null;
    aiConnections: AiConnection[];
}>();

const form = useForm({
    repository: '',
    name: '',
    deploy_branch: 'main',
    app_url: '',
    instructions: '' as string | null,
    allowed_hosts: '' as string | null,
    ai_connection_id: null as number | null,
});

watch(
    () => form.repository,
    (name) => {
        const repository = props.repositories.find((item) => item.full_name === name);

        if (repository) {
            form.name = repository.full_name.split('/')[1];
            form.deploy_branch = repository.default_branch;
        }
    },
);
</script>

<template>
    <Head title="New project" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-semibold text-gray-900">New project</h1>
        </template>

        <section v-if="!githubConnected" class="card">
            <p class="text-sm text-gray-600">Connect GitHub before creating a project.</p>
            <Link :href="route('connections.index')" class="btn-primary mt-4">Go to Connections</Link>
        </section>

        <section v-else class="card">
            <p v-if="repositoriesError" class="mb-4 text-sm text-red-700">{{ repositoriesError }}</p>
            <p class="mb-4 text-sm text-gray-600">
                Missing a repository?
                <a v-if="installUrl" :href="installUrl" class="font-medium text-black underline">Give Proofrun access to it</a>.
            </p>
            <form class="grid gap-4 md:grid-cols-2" @submit.prevent="form.post(route('projects.store'))">
                <label class="field-label md:col-span-2">
                    Repository
                    <select v-model="form.repository" class="field">
                        <option value="" disabled>Choose a repository</option>
                        <option v-for="repository in repositories" :key="repository.full_name" :value="repository.full_name">
                            {{ repository.full_name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.repository" />
                </label>
                <ProjectFields v-model:form="form" :ai-connections="aiConnections" />
                <div class="md:col-span-2"><button class="btn-primary" :disabled="form.processing">Create project</button></div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
