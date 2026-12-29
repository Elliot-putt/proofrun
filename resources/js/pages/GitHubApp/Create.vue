<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{ manifest: string; action: string; webhooks: boolean }>();
</script>

<template>
    <Head title="Set up the GitHub App" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-semibold text-gray-900">Set up the GitHub App</h1>
        </template>

        <section class="card">
            <p class="text-sm text-gray-600">
                GitHub will ask you to confirm the name, then send you back here with the keys filled in. The app can read code and pull requests, and
                write comments and labels.
            </p>
            <p v-if="!webhooks" class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">
                This install is on a local address GitHub cannot reach, so merge notifications are off. The deploy call still starts tests.
            </p>
            <form :action="action" method="post" class="mt-4">
                <input type="hidden" name="manifest" :value="manifest" />
                <button class="btn-primary">Create the app on GitHub</button>
            </form>
        </section>
    </AuthenticatedLayout>
</template>
