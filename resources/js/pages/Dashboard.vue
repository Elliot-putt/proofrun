<script setup lang="ts">
import RunList from '@/Components/RunList.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { RunSummary } from '@/types/proofrun';
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    setup: { github: boolean; ai: boolean; runner: boolean; project: boolean };
    runs: RunSummary[];
}>();

usePoll(10000, { only: ['runs'] });

const steps = computed(() => [
    { done: props.setup.github, title: 'Connect GitHub', text: 'So Proofrun can see your repositories and pull requests.', to: 'connections.index' },
    {
        done: props.setup.runner,
        title: 'Deploy your runner',
        text: 'A container in your own Cloudflare account runs the browser.',
        to: 'connections.index',
    },
    { done: props.setup.ai, title: 'Add an AI model', text: 'Paste a key for the model that should do the testing.', to: 'connections.index' },
    {
        done: props.setup.project,
        title: 'Create a project',
        text: 'Pick a repository, the site to test and the accounts to sign in with.',
        to: 'projects.create',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-semibold text-gray-900">Dashboard</h1>
        </template>

        <section v-if="steps.some((step) => !step.done)" class="card">
            <div class="flex items-center justify-between gap-3">
                <h2 class="card-title">Get set up</h2>
                <span class="text-sm text-gray-500">{{ steps.filter((step) => step.done).length }} of {{ steps.length }} done</span>
            </div>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-100">
                <div
                    class="h-full bg-green-500 transition-all"
                    :style="{ width: `${(steps.filter((step) => step.done).length / steps.length) * 100}%` }"
                ></div>
            </div>
            <ol class="mt-4 space-y-3">
                <li v-for="(step, index) in steps" :key="step.title" class="flex items-start gap-3">
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                        :class="step.done ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
                    >
                        {{ step.done ? '✓' : index + 1 }}
                    </span>
                    <span>
                        <Link :href="route(step.to)" class="text-sm font-medium text-gray-900 hover:underline">{{ step.title }}</Link>
                        <span class="block text-sm text-gray-600">{{ step.text }}</span>
                    </span>
                </li>
            </ol>
        </section>

        <section class="card">
            <h2 class="card-title">Recent test runs</h2>
            <RunList :runs="runs" />
        </section>
    </AuthenticatedLayout>
</template>
