<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import ProjectFields from '@/Components/ProjectFields.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AiConnection } from '@/types/proofrun';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    repositories?: { items: { full_name: string; default_branch: string; private: boolean }[]; error: string | null };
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

const refreshing = ref(false);
const loading = computed(() => props.repositories === undefined || refreshing.value);
const options = computed(() =>
    (props.repositories?.items ?? []).map((item) => ({ value: item.full_name, label: item.full_name, hint: item.private ? 'Private' : 'Public' })),
);
const refresh = () =>
    router.reload({
        only: ['repositories'],
        data: { refresh: 1 },
        onStart: () => (refreshing.value = true),
        onFinish: () => (refreshing.value = false),
    });

watch(
    () => form.repository,
    (name) => {
        const repository = props.repositories?.items.find((item) => item.full_name === name);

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
            <p v-if="repositories?.error" class="mb-4 text-sm text-red-700">{{ repositories.error }}</p>
            <p class="mb-4 text-sm text-gray-600">
                Missing a repository?
                <a v-if="installUrl" :href="installUrl" class="font-medium text-black underline">Give Proofrun access to it</a>, then
                <button type="button" class="font-medium text-black underline" :disabled="loading" @click="refresh">refresh the list</button>.
            </p>
            <form class="grid gap-4 md:grid-cols-2" @submit.prevent="form.post(route('projects.store'))">
                <div class="md:col-span-2">
                    <SearchSelect
                        v-model="form.repository"
                        label="Repository"
                        placeholder="Choose a repository"
                        :options="options"
                        :loading="loading"
                    />
                    <InputError :message="form.errors.repository" />
                </div>
                <ProjectFields v-model:form="form" :ai-connections="aiConnections" />
                <div class="md:col-span-2"><button class="btn-primary" :disabled="form.processing">Create project</button></div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
