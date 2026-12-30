<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import ApiTokensForm from './Partials/ApiTokensForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    tokens: App.Data.Account.ApiTokenData[];
    abilities: App.Data.Account.TokenAbilityData[];
    apiToken: string | null;
    apiUrl: string;
}>();
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="page-title">Profile</h1>
        </template>

        <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
        <UpdatePasswordForm />
        <ApiTokensForm :tokens="tokens" :abilities="abilities" :api-token="apiToken" :api-url="apiUrl" />
        <DeleteUserForm />
    </AuthenticatedLayout>
</template>
