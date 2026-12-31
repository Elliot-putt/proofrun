<script setup lang="ts">
import SpendSummary from '@/Components/SpendSummary.vue';
import CopyButton from '@/Components/CopyButton.vue';
import FixList from '@/Components/FixList.vue';
import FormField from '@/Components/FormField.vue';
import FormSection from '@/Components/FormSection.vue';
import ToggleField from '@/Components/ToggleField.vue';
import InstructionDraft from '@/Components/InstructionDraft.vue';
import Notice from '@/Components/Notice.vue';
import ProjectFields from '@/Components/ProjectFields.vue';
import RunList from '@/Components/RunList.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import SetupChecklist from '@/Components/SetupChecklist.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';

const props = defineProps<{
    project: App.Data.Projects.ProjectData;
    credentials: App.Data.Projects.CredentialData[];
    runs: App.Data.Runs.RunSummaryData[];
    aiConnections: App.Data.Connections.AiConnectionData[];
    deployToken: string | null;
    deployUrl: string;
    fixes: App.Data.Runs.FixListItemData[];
    slackConnected: boolean;
    slackChannels?: string[];
    spend: App.Data.Costs.SpendData;
    readiness: App.Data.Projects.ReadinessCheckData[];
}>();

usePoll(10000, { only: ['runs', 'fixes', 'spend', 'readiness'] });

const tabs = [
    { key: 'runs', label: 'Test runs' },
    { key: 'settings', label: 'Settings' },
    { key: 'accounts', label: 'Sign-in accounts' },
    { key: 'deploy', label: 'Deploy trigger' },
    { key: 'fixes', label: 'Fixes' },
];
const checkFor: Record<string, string> = { settings: 'instructions', accounts: 'account', deploy: 'deploy' };
const needs = (key: string) => props.readiness.find((check) => check.key === checkFor[key] && !check.done);
const incomplete = computed(() => props.readiness.some((check) => !check.done));
const blocked = computed(() => props.readiness.some((check) => !check.done && ['runner', 'model'].includes(check.key)));
const tab = ref(props.deployToken ? 'deploy' : 'runs');
const open = (key: string) => {
    tab.value = key;
    window.history.replaceState(window.history.state, '', `#${key}`);
};
const go = async (key: string) => {
    open(key);
    await nextTick();
    document.getElementById(`panel-${key}`)?.scrollIntoView({ block: 'start' });
    document.getElementById(`tab-${key}`)?.focus({ preventScroll: true });
};
const step = async (offset: number) => {
    const index = tabs.findIndex((item) => item.key === tab.value);

    open(tabs[(index + offset + tabs.length) % tabs.length].key);
    await nextTick();
    document.getElementById(`tab-${tab.value}`)?.focus();
};

onMounted(() => {
    const fromUrl = window.location.hash.slice(1);

    if (!props.deployToken && tabs.some((item) => item.key === fromUrl)) {
        tab.value = fromUrl;
    }
});

const settings = useForm({ ...props.project });
const channel = computed({
    get: () => settings.slack_channel ?? '',
    set: (value: string) => (settings.slack_channel = value || null),
});
const channelOptions = computed(() => [
    { value: '', label: "Don't post to Slack" },
    ...[...new Set([settings.slack_channel, ...(props.slackChannels ?? [])])]
        .filter((name): name is string => Boolean(name))
        .map((name) => ({ value: name, label: `#${name}` })),
]);
const account = useForm({ name: '', username: '', password: '', notes: '' });
const run = useForm({ pull_request_number: '' as string | number });

const curl = computed(
    () => `curl --fail-with-body -X POST ${props.deployUrl} \\
  -H "Authorization: Bearer $PROOFRUN_TOKEN" \\
  -H "Content-Type: application/json" \\
  -d "{\\"commit\\": \\"$GIT_SHA\\"}"`,
);

const editing = ref<App.Data.Projects.CredentialData | null>(null);
const stopEditing = () => {
    editing.value = null;
    account.reset();
    account.clearErrors();
};
const edit = async (credential: App.Data.Projects.CredentialData) => {
    stopEditing();
    editing.value = credential;
    Object.assign(account, { name: credential.name, username: credential.username, notes: credential.notes ?? '' });
    await nextTick();
    document.getElementById('account-name')?.focus();
};
const saveAccount = () => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    return editing.value
        ? account.put(route('projects.credentials.update', [props.project.id, editing.value.id]), options)
        : account.post(route('projects.credentials.store', props.project.id), options);
};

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
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-3xl font-bold [overflow-wrap:anywhere] sm:text-4xl">
                        <span class="highlight">{{ project.name }}</span>
                    </h1>
                    <p class="hint !mt-3 [overflow-wrap:anywhere]">{{ project.repository }} · {{ project.deploy_branch }}</p>
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-sm [overflow-wrap:anywhere]">
                        <a :href="project.app_url" target="_blank" rel="noreferrer" class="text-brand font-semibold underline">{{
                            project.app_url
                        }}</a>
                        <button type="button" class="btn-secondary btn-sm" @click="go('settings')">Change</button>
                    </p>
                </div>
                <span v-if="!project.enabled" class="bg-waiting-tint text-waiting rounded-full px-3 py-1 text-xs font-bold">Paused</span>
            </div>
        </template>

        <SetupChecklist v-if="incomplete" :checks="readiness" @go="go" />

        <div class="border-line flex gap-1 overflow-x-auto border-b" role="tablist">
            <button
                v-for="item in tabs"
                :id="`tab-${item.key}`"
                :key="item.key"
                type="button"
                role="tab"
                :aria-selected="tab === item.key"
                :aria-controls="`panel-${item.key}`"
                :tabindex="tab === item.key ? 0 : -1"
                class="relative -mb-px shrink-0 border-b-4 px-3 py-2 text-sm font-semibold"
                :class="tab === item.key ? 'border-brand text-brand' : 'hover:text-ink border-transparent text-gray-500'"
                @click="open(item.key)"
                @keydown.right.prevent="step(1)"
                @keydown.left.prevent="step(-1)"
            >
                {{ item.label }}
                <span v-if="item.key === 'accounts'" class="text-edge ml-1 text-xs">{{ credentials.length }}</span>
                <span
                    v-if="needs(item.key)"
                    class="ml-1 inline-block h-2 w-2 rounded-full"
                    :class="needs(item.key)?.required ? 'bg-fail' : 'bg-highlight'"
                >
                    <span class="sr-only">Needs setting up</span>
                </span>
            </button>
        </div>

        <section v-show="tab === 'runs'" id="panel-runs" role="tabpanel" aria-labelledby="tab-runs" class="run-card scroll-mt-4 p-4 sm:p-6">
            <h2 class="card-title">Test runs</h2>
            <form class="mt-3 flex flex-wrap items-end gap-3" @submit.prevent="run.post(route('projects.runs.store', project.id))">
                <FormField label="Pull request number (empty runs a smoke test)" :error="run.errors.pull_request_number">
                    <input v-model="run.pull_request_number" type="number" min="1" class="field" />
                </FormField>
                <button class="btn-primary" :disabled="run.processing || blocked">Run now</button>
                <p v-if="blocked" class="text-fail w-full text-sm">Set up the runner and AI model above before running a test.</p>
            </form>
            <RunList :runs="runs" />
        </section>

        <SpendSummary v-show="tab === 'runs'" :spend="spend" />

        <section v-show="tab === 'fixes'" id="panel-fixes" role="tabpanel" aria-labelledby="tab-fixes" class="run-card scroll-mt-4 p-4 sm:p-6">
            <h2 class="card-title">Fixes</h2>
            <FixList :fixes="fixes" />
        </section>

        <section v-show="tab === 'deploy'" id="panel-deploy" role="tabpanel" aria-labelledby="tab-deploy" class="run-card scroll-mt-4 p-4 sm:p-6">
            <h2 class="card-title">Tell Proofrun when you have deployed</h2>
            <p class="hint">
                Call this from your pipeline once the deploy finishes. Send the commit you deployed. With the GitHub webhook on, merged pull requests
                wait here until a deploy that includes them arrives.
            </p>
            <Notice v-if="deployToken" tone="warning" class="mt-3">
                Copy this token into your CI secrets as <code>PROOFRUN_TOKEN</code>. It is shown once.
                <code class="mt-2 block font-semibold break-all">{{ deployToken }}</code>
                <CopyButton :text="deployToken" class="mt-2" />
            </Notice>
            <pre class="bg-ink text-sunk mt-3 overflow-x-auto rounded-md p-4 text-xs">{{ curl }}</pre>
            <CopyButton :text="curl" class="mt-3 mr-3" />
            <Link :href="route('projects.deploy-token.store', project.id)" method="post" as="button" class="btn-secondary mt-3"
                >Create a new token</Link
            >
        </section>

        <section
            v-show="tab === 'accounts'"
            id="panel-accounts"
            role="tabpanel"
            aria-labelledby="tab-accounts"
            class="run-card scroll-mt-4 p-4 sm:p-6"
        >
            <h2 class="card-title">Accounts to sign in with</h2>
            <p class="hint">Name each account by its role, such as Admin or Customer. The model sees the name, never the password.</p>
            <ul v-if="credentials.length" class="divide-sunk mt-3 divide-y">
                <li v-for="credential in credentials" :key="credential.id" class="flex items-center justify-between gap-4 py-2 text-sm">
                    <span
                        ><strong>{{ credential.name }}</strong> · {{ credential.username }}</span
                    >
                    <span class="flex shrink-0 gap-4">
                        <button
                            type="button"
                            class="text-brand font-semibold hover:underline"
                            :aria-label="`Edit ${credential.name}`"
                            @click="edit(credential)"
                        >
                            Edit
                        </button>
                        <Link
                            :href="route('projects.credentials.destroy', [project.id, credential.id])"
                            method="delete"
                            as="button"
                            class="text-fail hover:underline"
                            preserve-scroll
                            @success="editing?.id === credential.id && stopEditing()"
                        >
                            Remove
                        </Link>
                    </span>
                </li>
            </ul>
            <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="saveAccount">
                <h3 v-if="editing" class="font-display text-lg font-bold md:col-span-2">Editing {{ editing.name }}</h3>
                <FormField label="Role name" :error="account.errors.name">
                    <input id="account-name" v-model="account.name" class="field" placeholder="Admin" />
                </FormField>
                <FormField label="Email or username" :error="account.errors.username">
                    <input v-model="account.username" class="field" autocomplete="off" />
                </FormField>
                <FormField :label="editing ? 'New password (empty keeps the current one)' : 'Password'" :error="account.errors.password">
                    <input v-model="account.password" type="password" class="field" autocomplete="new-password" />
                </FormField>
                <FormField label="Notes (optional)" :error="account.errors.notes">
                    <input v-model="account.notes" class="field" />
                </FormField>
                <div class="flex flex-wrap gap-3">
                    <button :class="editing ? 'btn-primary' : 'btn-secondary'" :disabled="account.processing">
                        {{ editing ? 'Save account' : 'Add account' }}
                    </button>
                    <button v-if="editing" type="button" class="btn-secondary" @click="stopEditing">Cancel</button>
                </div>
            </form>
        </section>

        <section v-show="tab === 'settings'" id="panel-settings" role="tabpanel" aria-labelledby="tab-settings" class="scroll-mt-4 space-y-5">
            <form class="space-y-5" @submit.prevent="settings.put(route('projects.update', project.id), { preserveScroll: true })">
                <ProjectFields v-model:form="settings" :ai-connections="aiConnections">
                    <template #project>
                        <ToggleField v-model="settings.enabled" label="Test this project" hint="Turn off to pause all runs." />
                    </template>
                    <template #tester>
                        <InstructionDraft :project="project" :has-model="aiConnections.length > 0" @use="settings.instructions = $event" />
                    </template>
                </ProjectFields>

                <FormSection title="Reporting" description="Where you hear about results.">
                    <ToggleField v-model="settings.comment_on_pull_request" label="Comment results on the pull request" />
                    <div v-if="slackConnected" class="md:col-span-2">
                        <SearchSelect
                            v-model="channel"
                            label="Slack channel for failures"
                            placeholder="Don't post to Slack"
                            allow-custom
                            :loading="slackChannels === undefined"
                            :options="channelOptions"
                            :error="settings.errors.slack_channel"
                        />
                        <p class="hint">A bot token must be invited to a private channel first.</p>
                    </div>
                    <p v-else class="hint md:col-span-2">
                        <Link :href="route('connections.index')" class="text-ink font-medium underline">Connect Slack</Link> to post failures to a
                        channel.
                    </p>
                </FormSection>

                <FormSection title="Automatic fixes" description="What happens after a failed run.">
                    <ToggleField
                        v-model="settings.auto_fix"
                        label="Try to fix failures and open a draft pull request"
                        hint="Your model edits the code without running it."
                    />
                    <Notice v-if="settings.auto_fix" tone="warning" class="md:col-span-2">
                        Review every fix before merging. Your CI runs on the branch it opens, and the GitHub App needs Contents: write.
                    </Notice>
                </FormSection>

                <div class="border-line bg-card sticky bottom-3 flex items-center gap-4 rounded-xl border p-3 shadow-sm">
                    <button class="btn-primary" :disabled="settings.processing">Save changes</button>
                    <p v-if="settings.hasErrors" class="text-fail text-sm" role="alert">Check the highlighted fields.</p>
                    <p v-else-if="settings.recentlySuccessful" class="text-ink-soft text-sm" role="status">Saved.</p>
                </div>
            </form>

            <div class="card border-fail/30 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="card-title">Delete project</h2>
                    <p class="hint">Removes the project and all of its runs. This cannot be undone.</p>
                </div>
                <button type="button" class="btn-danger" @click="remove">Delete project</button>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
