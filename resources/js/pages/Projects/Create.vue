<script setup lang="ts">
import ProjectFields from '@/Components/ProjectFields.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    repositories?: App.Data.Projects.RepositoryListData;
    githubConnected: boolean;
    installUrl: string | null;
    aiConnections: App.Data.Connections.AiConnectionData[];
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
            <h1 class="page-title">New project</h1>
        </template>

        <section v-if="!githubConnected" class="card">
            <p class="text-ink-soft text-sm">Connect GitHub before creating a project.</p>
            <Link :href="route('connections.index')" class="btn-primary mt-4">Go to Connections</Link>
        </section>

        <section v-else class="card">
            <p v-if="repositories?.error" class="mb-4 text-sm text-red-700">{{ repositories.error }}</p>
            <p class="text-ink-soft mb-4 text-sm">
                Missing a repository?
                <a v-if="installUrl" :href="installUrl" class="text-ink font-medium underline">Give Proofrun access to it</a>, then
                <button type="button" class="text-ink font-medium underline" :disabled="loading" @click="refresh">refresh the list</button>.
            </p>
            <form class="grid gap-4 md:grid-cols-2" @submit.prevent="form.post(route('projects.store'))">
                <SearchSelect
                    v-model="form.repository"
                    label="Repository"
                    placeholder="Choose a repository"
                    :options="options"
                    :loading="loading"
                    :error="form.errors.repository"
                    class="md:col-span-2"
                />
                <ProjectFields v-model:form="form" :ai-connections="aiConnections" />
                <div class="md:col-span-2"><button class="btn-primary" :disabled="form.processing">Create project</button></div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
