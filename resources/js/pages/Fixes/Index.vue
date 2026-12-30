<script setup lang="ts">
import FixList from '@/Components/FixList.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePoll } from '@inertiajs/vue3';

defineProps<{ fixes: App.Data.Runs.FixListItemData[] }>();

usePoll(10000, { only: ['fixes'] });
</script>

<template>
    <Head title="Fixes" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="page-title">Fixes</h1>
            <p class="hint">Pull requests Proofrun has written for failed runs.</p>
        </template>

        <section class="card">
            <FixList :fixes="fixes" />
        </section>
    </AuthenticatedLayout>
</template>
