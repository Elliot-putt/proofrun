<script setup lang="ts">
import Conversation, { type TranscriptEvent } from '@/Components/Conversation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { RunSummary } from '@/types/proofrun';
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps<{
    transcript: TranscriptEvent[];
    run: RunSummary & {
        finished: boolean;
        trigger: string;
        summary: string | null;
        error: string | null;
        repository: string;
        steps: { title: string; status: string; detail: string; screenshot: string | null }[];
        log: { at: string; type: string; text: string }[];
        screenshots: { name: string; url: string }[];
    };
}>();

const { stop } = usePoll(4000, { only: ['run', 'transcript'] });

watch(
    () => props.run.finished,
    (finished) => finished && stop(),
    { immediate: true },
);

const screenshotUrl = (name: string | null) => props.run.screenshots.find((shot) => shot.name === name)?.url;
</script>

<template>
    <Head title="Test run" />

    <AuthenticatedLayout wide>
        <template #header>
            <Link :href="route('runs.index')" class="text-sm text-gray-500 hover:text-black">← All runs · {{ run.project.name }}</Link>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-gray-900">
                    {{ run.pullRequestNumber ? `#${run.pullRequestNumber} ${run.title ?? ''}` : 'Smoke test' }}
                </h1>
                <StatusBadge :status="run.status" :label="run.statusLabel" />
            </div>
            <a
                v-if="run.pullRequestNumber"
                :href="`https://github.com/${run.repository}/pull/${run.pullRequestNumber}`"
                class="text-sm text-gray-600 underline"
                target="_blank"
                rel="noreferrer"
            >
                View the pull request
            </a>
        </template>

        <div class="grid items-start gap-5 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
            <div class="min-w-0 space-y-5">
                <section v-if="run.status === 'awaiting_deploy'" class="card">
                    <p class="text-sm text-gray-600">Merged and waiting for your deploy call. If it is already live, start the test now.</p>
                    <Link :href="route('runs.deployed', run.id)" method="post" as="button" class="btn-primary mt-4">It is deployed, test it</Link>
                </section>

                <section v-if="run.summary || run.error" class="card">
                    <p v-if="run.summary" class="text-gray-900">{{ run.summary }}</p>
                    <p v-if="run.error" class="mt-2 text-sm whitespace-pre-wrap text-red-700">{{ run.error }}</p>
                </section>

                <section v-if="run.steps.length" class="card">
                    <h2 class="card-title">What was checked</h2>
                    <ol class="mt-3 divide-y divide-gray-100">
                        <li v-for="(step, index) in run.steps" :key="index" class="py-3">
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-sm font-medium text-gray-900">{{ step.title }}</span>
                                <StatusBadge :status="step.status" />
                            </div>
                            <p class="hint">{{ step.detail }}</p>
                            <a v-if="screenshotUrl(step.screenshot)" :href="screenshotUrl(step.screenshot)" target="_blank" class="text-sm underline">
                                Screenshot
                            </a>
                        </li>
                    </ol>
                </section>

                <section v-if="run.screenshots.length" class="card">
                    <h2 class="card-title">Screenshots</h2>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <a v-for="shot in run.screenshots" :key="shot.name" :href="shot.url" target="_blank">
                            <img :src="shot.url" :alt="shot.name" loading="lazy" class="rounded-md border border-gray-200" />
                            <span class="text-xs text-gray-500">{{ shot.name }}</span>
                        </a>
                    </div>
                </section>

                <section class="card">
                    <h2 class="card-title">{{ run.finished ? 'Log' : 'Live log' }}</h2>
                    <p v-if="run.log.length === 0" class="hint">{{ run.finished ? 'Nothing was logged.' : 'Waiting for the tester to start…' }}</p>
                    <ul v-else class="mt-3 max-h-96 space-y-1 overflow-auto rounded-md bg-gray-900 p-4 font-mono text-xs text-gray-100">
                        <li
                            v-for="(line, index) in run.log"
                            :key="index"
                            class="break-words whitespace-pre-wrap"
                            :class="{ 'text-red-300': line.type === 'error' }"
                        >
                            {{ line.text }}
                        </li>
                    </ul>
                </section>
            </div>
            <Conversation :events="transcript" :finished="run.finished" :download="route('runs.transcript', run.id)" />
        </div>
    </AuthenticatedLayout>
</template>
