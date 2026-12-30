<script setup lang="ts">
import Attention from '@/Components/Dashboard/Attention.vue';
import Metrics from '@/Components/Dashboard/Metrics.vue';
import Pipeline from '@/Components/Dashboard/Pipeline.vue';
import RunCard from '@/Components/Dashboard/RunCard.vue';
import Throughput from '@/Components/Dashboard/Throughput.vue';
import type { Dashboard } from '@/Components/Dashboard/types';
import Verdict from '@/Components/Dashboard/Verdict.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    setup: { github: boolean; ai: boolean; runner: boolean; project: boolean };
    dashboard: Dashboard;
}>();

usePoll(10000, { only: ['dashboard'] });

const loadedAt = ref(new Date());
watch(
    () => props.dashboard,
    () => (loadedAt.value = new Date()),
);
const refresh = () => router.reload({ only: ['dashboard'] });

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
        <div class="space-y-16 pt-4 pb-8">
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

            <Verdict :today="dashboard.today" :waiting="dashboard.attention.length" :runs="dashboard.recent.length" />
            <Attention v-if="dashboard.attention.length" :runs="dashboard.attention" />
            <Pipeline :stages="dashboard.stages" />
            <Throughput :hours="dashboard.hours" />
            <div class="grid items-start gap-6 lg:grid-cols-[1.1fr_1fr]">
                <RunCard title="What’s failing" empty="Nothing is failing." :runs="dashboard.failing" rerun />
                <RunCard title="Recent runs" empty="No test runs yet." :runs="dashboard.recent" />
            </div>
            <Metrics :metrics="dashboard.metrics" />
            <footer class="border-line text-ink-soft flex flex-wrap items-center gap-2 border-t pt-6 text-xs">
                <span class="bg-pass h-1.5 w-1.5 rounded-full" aria-hidden="true"></span>
                <span>Loaded {{ loadedAt.toLocaleTimeString() }}</span>
                <span aria-hidden="true">·</span>
                <button type="button" class="font-semibold uppercase hover:underline" @click="refresh">Refresh</button>
            </footer>
        </div>
    </AuthenticatedLayout>
</template>
