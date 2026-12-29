<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import type { AiConnection } from '@/types/proofrun';

defineProps<{ aiConnections: AiConnection[] }>();

const form = defineModel<{
    name: string;
    deploy_branch: string;
    app_url: string;
    instructions: string | null;
    allowed_hosts: string | null;
    ai_connection_id: number | null;
    errors: Partial<Record<string, string>>;
}>('form', { required: true });
</script>

<template>
    <label class="field-label">
        Name
        <input v-model="form.name" class="field" />
        <InputError :message="form.errors.name" />
    </label>
    <label class="field-label">
        Branch that deploys
        <input v-model="form.deploy_branch" class="field" />
        <InputError :message="form.errors.deploy_branch" />
    </label>
    <label class="field-label md:col-span-2">
        Where to test (your login page)
        <input v-model="form.app_url" inputmode="url" autocapitalize="off" spellcheck="false" class="field" placeholder="staging.example.com/login" />
        <InputError :message="form.errors.app_url" />
    </label>
    <label class="field-label md:col-span-2">
        Other hosts the browser may reach (optional)
        <input v-model="form.allowed_hosts" class="field" placeholder="cdn.example.com auth.example.com" />
        <span class="hint block font-normal">Everything except your login page's host is blocked. Add your asset or sign-in hosts here.</span>
        <InputError :message="form.errors.allowed_hosts" />
    </label>
    <label class="field-label md:col-span-2">
        Instructions for the tester
        <textarea
            v-model="form.instructions"
            rows="6"
            class="field"
            placeholder="How to get around your app, which account to use for what, and anything it must never touch."
        ></textarea>
        <InputError :message="form.errors.instructions" />
    </label>
    <label class="field-label md:col-span-2">
        AI model
        <select v-model="form.ai_connection_id" class="field">
            <option :value="null">My newest model</option>
            <option v-for="connection in aiConnections" :key="connection.id" :value="connection.id">
                {{ connection.label }} · {{ connection.model }}
            </option>
        </select>
        <InputError :message="form.errors.ai_connection_id" />
    </label>
</template>
