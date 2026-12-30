<script setup lang="ts">
import CopyButton from '@/Components/CopyButton.vue';
import FormField from '@/Components/FormField.vue';
import { ago } from '@/utils/format';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    tokens: App.Data.Account.ApiTokenData[];
    abilities: App.Data.Account.TokenAbilityData[];
    apiToken: string | null;
    apiUrl: string;
}>();

const form = useForm({ name: '', abilities: props.abilities.map((ability) => ability.value) });

const create = () => form.post(route('tokens.store'), { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <section class="card">
        <h2 class="card-title">API tokens</h2>
        <p class="hint">
            Send a token as a bearer token to <code class="font-mono break-all">{{ apiUrl }}</code>.
        </p>

        <div v-if="apiToken" class="bg-pass-tint mt-4 rounded-lg p-3" role="status">
            <p class="text-pass text-sm font-semibold">Copy your new token now. It will not be shown again.</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <code class="min-w-0 font-mono text-sm break-all">{{ apiToken }}</code>
                <CopyButton :text="apiToken" />
            </div>
        </div>

        <ul v-if="tokens.length" class="divide-line mt-4 divide-y">
            <li v-for="token in tokens" :key="token.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold">{{ token.name }}</span>
                    <span class="text-ink-soft block text-xs">
                        {{ token.abilities.join(', ') }} · {{ token.lastUsedAt ? `used ${ago(token.lastUsedAt)}` : 'never used' }}
                    </span>
                </span>
                <Link :href="route('tokens.destroy', token.id)" method="delete" as="button" preserve-scroll class="btn-danger btn-sm">Revoke</Link>
            </li>
        </ul>

        <form class="mt-4 space-y-4" @submit.prevent="create">
            <FormField label="Token name" :error="form.errors.name">
                <input v-model="form.name" type="text" class="field max-w-md" required maxlength="60" placeholder="CI pipeline" />
            </FormField>
            <fieldset>
                <legend class="field-label">What it can do</legend>
                <label v-for="ability in abilities" :key="ability.value" class="mt-2 flex items-center gap-2 text-sm">
                    <input v-model="form.abilities" type="checkbox" :value="ability.value" class="border-edge text-brand rounded" />
                    {{ ability.label }}
                </label>
                <p v-if="form.errors.abilities" class="text-fail mt-2 text-sm" role="alert">{{ form.errors.abilities }}</p>
            </fieldset>
            <button class="btn-primary" :disabled="form.processing">Create token</button>
        </form>
    </section>
</template>
