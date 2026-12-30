<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps<{ mustVerifyEmail?: boolean; status?: string }>();
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="page-title">Profile</h1>
        </template>

        <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />
        <UpdatePasswordForm />
        <DeleteUserForm />
    </AuthenticatedLayout>
</template>
