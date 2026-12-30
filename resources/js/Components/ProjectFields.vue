<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import SearchSelect from '@/Components/SearchSelect.vue';
import { computed } from 'vue';

const props = defineProps<{ aiConnections: App.Data.Connections.AiConnectionData[] }>();

const form = defineModel<{
    name: string;
    deploy_branch: string;
    app_url: string;
    instructions: string | null;
    allowed_hosts: string | null;
    ai_connection_id: number | null;
    errors: Partial<Record<string, string>>;
}>('form', { required: true });

const modelOptions = computed(() => [
    { value: '', label: 'My newest model' },
    ...props.aiConnections.map((item) => ({ value: String(item.id), label: item.model, hint: item.label, icon: item.provider })),
]);
const chosenModel = computed({
    get: () => String(form.value.ai_connection_id ?? ''),
    set: (value: string) => (form.value.ai_connection_id = value === '' ? null : Number(value)),
});
</script>

<template>
    <FormField label="Name" :error="form.errors.name">
        <input v-model="form.name" class="field" />
    </FormField>
    <FormField label="Branch that deploys" :error="form.errors.deploy_branch">
        <input v-model="form.deploy_branch" class="field" />
    </FormField>
    <FormField label="Where to test (your login page)" :error="form.errors.app_url" class="md:col-span-2">
        <input v-model="form.app_url" inputmode="url" autocapitalize="off" spellcheck="false" class="field" placeholder="staging.example.com/login" />
    </FormField>
    <FormField
        label="Other hosts the browser may reach (optional)"
        hint="Everything except your login page's host is blocked. Add your asset or sign-in hosts here."
        :error="form.errors.allowed_hosts"
        class="md:col-span-2"
    >
        <input v-model="form.allowed_hosts" class="field" placeholder="cdn.example.com auth.example.com" />
    </FormField>
    <FormField label="Instructions for the tester" :error="form.errors.instructions" class="md:col-span-2">
        <textarea
            v-model="form.instructions"
            rows="6"
            class="field"
            placeholder="How to get around your app, which account to use for what, and anything it must never touch."
        ></textarea>
    </FormField>
    <SearchSelect v-model="chosenModel" label="AI model" :options="modelOptions" :error="form.errors.ai_connection_id" class="md:col-span-2" />
</template>
