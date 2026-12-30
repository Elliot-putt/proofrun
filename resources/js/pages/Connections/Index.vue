<script setup lang="ts">
import ConnectedBadge from '@/Components/ConnectedBadge.vue';
import FormField from '@/Components/FormField.vue';
import InputError from '@/Components/InputError.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import ProviderPicker from '@/Components/ProviderPicker.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePoll } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    github: App.Data.Connections.GitHubConnectionData;
    cloudflare: App.Data.Connections.CloudflareConnectionData;
    cloudflareAccounts?: App.Data.Integrations.CloudflareAccountData[];
    providers: App.Data.Connections.AiProviderData[];
    aiConnections: App.Data.Connections.AiConnectionData[];
    slack: App.Data.Connections.SlackConnectionData;
}>();

const { start, stop } = usePoll(5000, { only: ['cloudflare'] }, { autoStart: false });

watch(
    () => props.cloudflare.connection?.runnerStatus,
    (status) => (status === 'deploying' ? start() : stop()),
    { immediate: true },
);

const slackForm = useForm({ bot_token: '' });
const saveSlack = () => slackForm.post(route('connections.slack.store'), { preserveScroll: true, onSuccess: () => slackForm.reset() });
const tokenForm = useForm({ api_token: '', account_id: '' });
const aiForm = useForm({ provider: 'anthropic', model: '', api_key: '', region: 'us-east-1' });
const models = ref<App.Data.Integrations.AiModelData[]>([]);
const provider = computed(() => props.providers.find((item) => item.value === aiForm.provider));

const runnerTones: Record<App.Enums.RunnerStatus, App.Enums.RunStatus> = {
    ready: 'passed',
    deploying: 'running',
    failed: 'failed',
    not_deployed: 'skipped',
};

const loadModels = async (value: string) => {
    aiForm.model = '';
    models.value = [];

    try {
        const response = await fetch(route('connections.ai.models.index', value), { headers: { Accept: 'application/json' } });

        if (response.ok && aiForm.provider === value) {
            models.value = await response.json();
            aiForm.model = models.value[0]?.id ?? '';
        }
    } catch {
        models.value = [];
    }
};

watch(() => aiForm.provider, loadModels);
onMounted(() => loadModels(aiForm.provider));

const saveToken = () => tokenForm.post(route('connections.cloudflare.store'), { preserveScroll: true, onSuccess: () => tokenForm.reset() });
const saveModel = () => aiForm.post(route('connections.ai.store'), { preserveScroll: true, onSuccess: () => aiForm.reset('api_key') });
const changeAccount = (event: Event) =>
    router.put(route('connections.cloudflare.account.update'), { account_id: (event.target as HTMLSelectElement).value }, { preserveScroll: true });
</script>

<template>
    <Head title="Connections" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="page-title">Connections</h1>
        </template>

        <section class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title flex items-center gap-2"><ProviderIcon name="github" />GitHub</h2>
                <ConnectedBadge :connected="github.accounts.length > 0" />
            </div>

            <template v-if="!github.configured">
                <p class="hint">This Proofrun install has no GitHub App yet. It takes one click to create.</p>
                <Link :href="route('github-app.create')" class="btn-primary mt-4">Set up the GitHub App</Link>
            </template>
            <template v-else-if="github.accounts.length">
                <p class="hint">Repositories from every account here are offered when you create a project.</p>
                <ul class="divide-sunk mt-4 divide-y">
                    <li v-for="account in github.accounts" :key="account.id" class="flex items-center justify-between gap-3 py-2">
                        <strong class="text-sm">{{ account.login }}</strong>
                        <Link
                            v-if="github.canDisconnect"
                            :href="route('github.disconnect', account.id)"
                            method="delete"
                            as="button"
                            class="btn-danger"
                            >Disconnect</Link
                        >
                    </li>
                </ul>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a v-if="github.installUrl" :href="github.installUrl" class="btn-secondary">Choose repositories</a>
                    <a :href="route('github.redirect')" class="btn-secondary">Add another account</a>
                </div>
                <p class="hint mt-3">To add another account, switch to it on GitHub first, or pick it on GitHub's account screen.</p>
            </template>
            <template v-else>
                <p class="hint">Connect your GitHub account to pick repositories.</p>
                <a :href="route('github.redirect')" class="btn-primary mt-4">Connect GitHub</a>
            </template>
        </section>

        <section class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title flex items-center gap-2"><ProviderIcon name="cloudflare" />Cloudflare</h2>
                <ConnectedBadge :connected="cloudflare.connection !== null" />
            </div>
            <p class="hint">
                Tests run in a container in your own Cloudflare account, so Cloudflare bills you directly. Containers need the Workers Paid plan.
            </p>
            <p v-if="cloudflare.localRunner" class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">
                This install is set to use a local Docker runner, so no deploy is needed.
            </p>

            <div v-if="cloudflare.connection" class="mt-4 space-y-4">
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <span class="text-gray-700"
                        >Account: <strong>{{ cloudflare.connection.accountName }}</strong></span
                    >
                    <select
                        v-if="(cloudflareAccounts?.length ?? 0) > 1"
                        class="field w-auto"
                        aria-label="Cloudflare account"
                        :value="cloudflare.connection.accountId"
                        @change="changeAccount"
                    >
                        <option v-for="account in cloudflareAccounts" :key="account.id" :value="account.id">{{ account.name }}</option>
                    </select>
                    <StatusBadge
                        :status="runnerTones[cloudflare.connection.runnerStatus]"
                        :label="`Runner: ${cloudflare.connection.runnerStatus.replaceAll('_', ' ')}`"
                    />
                </div>
                <p v-if="cloudflare.connection.runnerUrl" class="text-ink-soft text-sm break-all">{{ cloudflare.connection.runnerUrl }}</p>
                <pre
                    v-if="cloudflare.connection.runnerError"
                    class="max-h-48 overflow-auto rounded-md bg-red-50 p-3 text-xs whitespace-pre-wrap text-red-800"
                    >{{ cloudflare.connection.runnerError }}</pre>
                <div class="flex flex-wrap gap-3">
                    <Link
                        :href="route('connections.cloudflare.runner.store')"
                        method="post"
                        as="button"
                        class="btn-primary"
                        :disabled="cloudflare.connection.runnerStatus === 'deploying'"
                    >
                        {{ cloudflare.connection.runnerStatus === 'ready' ? 'Redeploy runner' : 'Deploy runner' }}
                    </Link>
                    <Link :href="route('connections.cloudflare.destroy')" method="delete" as="button" class="btn-danger">Disconnect</Link>
                </div>
            </div>

            <div v-else class="mt-4 space-y-5">
                <a v-if="cloudflare.oauthAvailable" :href="route('connections.cloudflare.redirect')" class="btn-primary">Log in with Cloudflare</a>
                <p v-else class="border-line bg-paper rounded-md border px-3 py-2 text-sm text-gray-700">
                    "Log in with Cloudflare" appears once this install has a Cloudflare OAuth client. Create one under Manage Account, OAuth clients,
                    then set <code>CLOUDFLARE_CLIENT_ID</code> and <code>CLOUDFLARE_CLIENT_SECRET</code> in <code>.env</code>. Until then, use an API
                    token.
                </p>
                <form class="grid gap-4 md:grid-cols-2" @submit.prevent="saveToken">
                    <FormField :label="cloudflare.oauthAvailable ? 'Or paste an API token' : 'API token'" :error="tokenForm.errors.api_token">
                        <input v-model="tokenForm.api_token" type="password" class="field" autocomplete="off" />
                    </FormField>
                    <FormField label="Account ID (optional)" :error="tokenForm.errors.account_id">
                        <input v-model="tokenForm.account_id" type="text" class="field" />
                    </FormField>
                    <div><button class="btn-secondary" :disabled="tokenForm.processing">Connect with token</button></div>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Slack</h2>
                <ConnectedBadge :connected="slack.workspace !== null" />
            </div>
            <p class="hint">Failed tests are posted to the channel you choose on each project.</p>
            <div v-if="slack.workspace" class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm">
                    Workspace: <strong>{{ slack.workspace }}</strong>
                </p>
                <Link :href="route('connections.slack.destroy')" method="delete" as="button" class="btn-danger">Disconnect</Link>
            </div>
            <template v-else>
                <ol class="text-ink-soft mt-3 list-decimal space-y-1 pl-5 text-sm">
                    <li>
                        <a :href="slack.createAppUrl" target="_blank" rel="noreferrer" class="text-ink font-medium underline">Create the Slack app</a
                        >, already filled in for you.
                    </li>
                    <li>Install it to your workspace.</li>
                    <li>Under OAuth &amp; Permissions, copy the bot token to post as Proofrun, or the user token to post as you.</li>
                </ol>
                <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="saveSlack">
                    <FormField label="Bot or user token" :error="slackForm.errors.bot_token">
                        <input v-model="slackForm.bot_token" type="password" class="field" autocomplete="off" placeholder="xoxb- or xoxp-" />
                    </FormField>
                    <div class="md:col-span-2"><button class="btn-secondary" :disabled="slackForm.processing">Connect Slack</button></div>
                </form>
            </template>
        </section>

        <section class="card">
            <h2 class="card-title">AI models</h2>
            <p class="hint">The model that reads the change and drives the browser. Keys are stored encrypted.</p>
            <p v-if="aiForm.provider === 'cloudflare-workers-ai'" class="hint">Workers AI uses your Cloudflare connection, so it needs no key.</p>

            <ul v-if="aiConnections.length" class="divide-sunk mt-3 divide-y">
                <li v-for="connection in aiConnections" :key="connection.id" class="flex items-center justify-between gap-4 py-2 text-sm">
                    <span class="flex min-w-0 items-center gap-2">
                        <ProviderIcon :name="connection.provider" class="text-lg" />
                        <strong>{{ connection.label }}</strong>
                        <span class="text-ink-soft truncate">{{ connection.model }}</span>
                    </span>
                    <Link :href="route('connections.ai.destroy', connection.id)" method="delete" as="button" class="text-red-700 hover:underline"
                        >Remove</Link
                    >
                </li>
            </ul>

            <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="saveModel">
                <div class="md:col-span-2">
                    <ProviderPicker v-model="aiForm.provider" :providers="providers" />
                    <InputError :message="aiForm.errors.provider" />
                </div>
                <SearchSelect
                    v-model="aiForm.model"
                    label="Model"
                    placeholder="Choose a model"
                    allow-custom
                    :options="models.map((model) => ({ value: model.id, label: model.name, hint: model.id, icon: aiForm.provider }))"
                    :error="aiForm.errors.model"
                    class="md:col-span-2"
                />
                <FormField
                    v-if="provider?.needsKey"
                    :label="aiForm.provider === 'amazon-bedrock' ? 'Bedrock API key' : 'API key'"
                    :error="aiForm.errors.api_key"
                >
                    <input v-model="aiForm.api_key" type="password" class="field" autocomplete="off" />
                </FormField>
                <FormField v-if="provider?.needsRegion" label="AWS region" :error="aiForm.errors.region">
                    <input v-model="aiForm.region" class="field" />
                </FormField>
                <div class="md:col-span-2"><button class="btn-primary" :disabled="aiForm.processing">Add model</button></div>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
