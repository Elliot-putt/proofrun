<script setup lang="ts">
import SpendSummary from '@/Components/SpendSummary.vue';
import Attention from '@/Components/Dashboard/Attention.vue';
import Metrics from '@/Components/Dashboard/Metrics.vue';
import Pipeline from '@/Components/Dashboard/Pipeline.vue';
import RunCard from '@/Components/Dashboard/RunCard.vue';
import Throughput from '@/Components/Dashboard/Throughput.vue';
import Verdict from '@/Components/Dashboard/Verdict.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    setup: App.Data.Dashboard.SetupData;
    dashboard: App.Data.Dashboard.DashboardData;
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
const remaining = computed(() => steps.value.filter((step) => !step.done).length);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout wide>
        <div class="space-y-7 pb-4">
            <Verdict
                :today="dashboard.today"
                :waiting="dashboard.attention.length"
                :runs="dashboard.recent.length"
                :pass-rate="dashboard.metrics.passRate"
            />

            <section v-if="remaining" class="dash-list tone-brand rise" style="--step: 1">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="text-2xl font-bold">Get set up</h2>
                    <span class="font-hand text-brand -rotate-2 text-2xl">{{ remaining }} to go</span>
                </div>
                <ol class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="(step, index) in steps" :key="step.title">
                        <Link :href="route(step.to)" class="dash-run h-full !flex-nowrap !items-start" :class="{ 'ring-brand ring-2': !step.done }">
                            <span class="dash-dot" :class="{ 'is-passed': step.done }">{{ step.done ? '✓' : index + 1 }}</span>
                            <span>
                                <span class="block text-sm font-bold">{{ step.title }}</span>
                                <span class="text-ink-soft block text-xs">{{ step.text }}</span>
                            </span>
                        </Link>
                    </li>
                </ol>
            </section>
            <Attention v-if="dashboard.attention.length" :runs="dashboard.attention" />
            <Pipeline :stages="dashboard.stages" />
            <SpendSummary :spend="dashboard.spend" />
            <div class="grid items-stretch gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <Throughput :hours="dashboard.hours" />
                <Metrics :metrics="dashboard.metrics" />
            </div>
            <div class="grid items-start gap-5 lg:grid-cols-2">
                <RunCard
                    title="What’s failing"
                    empty="Nothing is failing."
                    :runs="dashboard.failing"
                    :query="{ status: 'failed,errored,could_not_test', since: '7d' }"
                    rerun
                />
                <RunCard title="Recent runs" empty="No test runs yet." :runs="dashboard.recent" />
            </div>
            <footer class="border-line text-ink-soft flex flex-wrap items-center gap-2 border-t pt-6 text-xs">
                <span class="bg-pass h-1.5 w-1.5 rounded-full" aria-hidden="true"></span>
                <span>Loaded {{ loadedAt.toLocaleTimeString() }}</span>
                <span aria-hidden="true">·</span>
                <button type="button" class="font-semibold uppercase hover:underline" @click="refresh">Refresh</button>
            </footer>
        </div>
    </AuthenticatedLayout>
</template>
