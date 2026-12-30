<script setup lang="ts">
import CopyButton from '@/Components/CopyButton.vue';
import InputError from '@/Components/InputError.vue';
import ProjectFields from '@/Components/ProjectFields.vue';
import RunList from '@/Components/RunList.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { AiConnection, RunSummary } from '@/types/proofrun';
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    project: {
        id: string;
        name: string;
        repository: string;
        deploy_branch: string;
        app_url: string;
        instructions: string | null;
        allowed_hosts: string | null;
        ai_connection_id: number | null;
        enabled: boolean;
        comment_on_pull_request: boolean;
    };
    credentials: { id: number; name: string; username: string; notes: string | null }[];
    runs: RunSummary[];
    aiConnections: AiConnection[];
    deployToken: string | null;
    deployUrl: string;
}>();

usePoll(10000, { only: ['runs'] });

const tabs = [
    { key: 'runs', label: 'Test runs' },
    { key: 'accounts', label: 'Sign-in accounts' },
    { key: 'deploy', label: 'Deploy trigger' },
    { key: 'settings', label: 'Settings' },
];
const fromUrl = window.location.hash.slice(1);
const tab = ref(props.deployToken ? 'deploy' : tabs.some((item) => item.key === fromUrl) ? fromUrl : 'runs');
const open = (key: string) => {
    tab.value = key;
    window.history.replaceState(window.history.state, '', `#${key}`);
};

const settings = useForm({ ...props.project });
const account = useForm({ name: '', username: '', password: '', notes: '' });
const run = useForm({ pull_request_number: '' as string | number });

const curl = computed(
    () => `curl --fail-with-body -X POST ${props.deployUrl} \\
  -H "Authorization: Bearer $PROOFRUN_TOKEN" \\
  -H "Content-Type: application/json" \\
  -d "{\\"commit\\": \\"$GIT_SHA\\"}"`,
);

const addAccount = () =>
    account.post(route('projects.credentials.store', props.project.id), { preserveScroll: true, onSuccess: () => account.reset() });

const remove = () => {
    if (window.confirm(`Delete ${props.project.name} and all of its runs?`)) {
        router.delete(route('projects.destroy', props.project.id));
    }
};
</script>

<template>
    <Head :title="project.name" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-semibold text-gray-900">{{ project.name }}</h1>
            <p class="hint">{{ project.repository }} · {{ project.deploy_branch }} · {{ project.app_url }}</p>
        </template>

        <div class="flex gap-1 overflow-x-auto border-b border-gray-200" role="tablist">
            <button
                v-for="item in tabs"
                :key="item.key"
                type="button"
                role="tab"
                :aria-selected="tab === item.key"
                class="-mb-px shrink-0 border-b-2 px-3 py-2 text-sm font-medium"
                :class="tab === item.key ? 'border-black text-black' : 'border-transparent text-gray-500 hover:text-black'"
                @click="open(item.key)"
            >
                {{ item.label }}
                <span v-if="item.key === 'accounts'" class="ml-1 text-xs text-gray-400">{{ credentials.length }}</span>
            </button>
        </div>

        <section v-show="tab === 'runs'" class="card">
            <h2 class="card-title">Test runs</h2>
            <form class="mt-3 flex flex-wrap items-end gap-3" @submit.prevent="run.post(route('projects.runs.store', project.id))">
                <label class="field-label">
                    Pull request number (empty runs a smoke test)
                    <input v-model="run.pull_request_number" type="number" min="1" class="field" />
                    <InputError :message="run.errors.pull_request_number" />
                </label>
                <button class="btn-primary" :disabled="run.processing">Run now</button>
            </form>
            <RunList :runs="runs" />
        </section>

        <section v-show="tab === 'deploy'" class="card">
            <h2 class="card-title">Tell Proofrun when you have deployed</h2>
            <p class="hint">
                Call this from your pipeline once the deploy finishes. Send <code>commit</code> or <code>pull_request</code>. With the GitHub webhook
                on, merged pull requests wait here until this call arrives.
            </p>
            <div v-if="deployToken" class="mt-3 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Copy this token into your CI secrets as <code>PROOFRUN_TOKEN</code>. It is shown once.
                <code class="mt-2 block font-semibold break-all">{{ deployToken }}</code>
                <CopyButton :text="deployToken" class="mt-2" />
            </div>
            <pre class="mt-3 overflow-x-auto rounded-md bg-gray-900 p-4 text-xs text-gray-100">{{ curl }}</pre>
            <CopyButton :text="curl" class="mt-3 mr-3" />
            <Link :href="route('projects.token', project.id)" method="post" as="button" class="btn-secondary mt-3">Create a new token</Link>
        </section>

        <section v-show="tab === 'accounts'" class="card">
            <h2 class="card-title">Accounts to sign in with</h2>
            <p class="hint">Name each account by its role, such as Admin or Customer. The model sees the name, never the password.</p>
            <ul v-if="credentials.length" class="mt-3 divide-y divide-gray-100">
                <li v-for="credential in credentials" :key="credential.id" class="flex items-center justify-between gap-4 py-2 text-sm">
                    <span
                        ><strong>{{ credential.name }}</strong> · {{ credential.username }}</span
                    >
                    <Link
                        :href="route('projects.credentials.destroy', [project.id, credential.id])"
                        method="delete"
                        as="button"
                        class="text-red-700 hover:underline"
                    >
                        Remove
                    </Link>
                </li>
            </ul>
            <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="addAccount">
                <label class="field-label">
                    Role name
                    <input v-model="account.name" class="field" placeholder="Admin" />
                    <InputError :message="account.errors.name" />
                </label>
                <label class="field-label">
                    Email or username
                    <input v-model="account.username" class="field" autocomplete="off" />
                    <InputError :message="account.errors.username" />
                </label>
                <label class="field-label">
                    Password
                    <input v-model="account.password" type="password" class="field" autocomplete="new-password" />
                    <InputError :message="account.errors.password" />
                </label>
                <label class="field-label">
                    Notes (optional)
                    <input v-model="account.notes" class="field" />
                    <InputError :message="account.errors.notes" />
                </label>
                <div><button class="btn-secondary" :disabled="account.processing">Add account</button></div>
            </form>
        </section>

        <section v-show="tab === 'settings'" class="card">
            <h2 class="card-title">Settings</h2>
            <form
                class="mt-4 grid gap-4 md:grid-cols-2"
                @submit.prevent="settings.put(route('projects.update', project.id), { preserveScroll: true })"
            >
                <ProjectFields v-model:form="settings" :ai-connections="aiConnections" />
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input v-model="settings.enabled" type="checkbox" class="rounded border-gray-300" /> Test this project
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input v-model="settings.comment_on_pull_request" type="checkbox" class="rounded border-gray-300" /> Comment results on the pull
                    request
                </label>
                <div class="flex gap-3 md:col-span-2">
                    <button class="btn-primary" :disabled="settings.processing">Save</button>
                    <button type="button" class="btn-danger" @click="remove">Delete project</button>
                </div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
