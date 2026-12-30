<script setup lang="ts">
import { money } from '@/utils/money';
import Conversation from '@/Components/Conversation.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { runName } from '@/utils/format';
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { watch } from 'vue';

const props = defineProps<{
    transcript: App.Data.Runs.RunEventData[];
    run: App.Data.Runs.RunDetailData;
}>();

const { start, stop } = usePoll(4000, { only: ['run', 'transcript'] }, { autoStart: false });

watch(
    () => !props.run.finished || ['queued', 'running'].includes(props.run.fix?.status ?? ''),
    (busy) => (busy ? start() : stop()),
    { immediate: true },
);

const screenshotUrl = (name: string | null) => props.run.screenshots.find((shot) => shot.name === name)?.url;
</script>

<template>
    <Head title="Test run" />

    <AuthenticatedLayout wide>
        <template #header>
            <Link :href="route('runs.index')" class="hover:text-ink text-sm text-gray-500">← All runs · {{ run.project.name }}</Link>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="page-title">{{ runName(run) }}</h1>
                <StatusBadge :status="run.status" :label="run.statusLabel" />
            </div>
            <a
                v-if="run.pullRequestNumber"
                :href="`https://github.com/${run.repository}/pull/${run.pullRequestNumber}`"
                class="text-ink-soft text-sm underline"
                target="_blank"
                rel="noreferrer"
            >
                View the pull request
            </a>
            <p class="hint">
                AI cost (estimate): testing {{ money(run.cost) }}<template v-if="run.fixCost.sessions"> · fixing {{ money(run.fixCost) }}</template>
            </p>
        </template>

        <div class="grid items-start gap-5 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]">
            <div class="min-w-0 space-y-5">
                <section v-if="run.status === 'awaiting_deploy'" class="card">
                    <p class="text-ink-soft text-sm">Merged and waiting for your deploy call. If it is already live, start the test now.</p>
                    <Link :href="route('runs.release', run.id)" method="post" as="button" class="btn-primary mt-4">It is deployed, test it</Link>
                </section>

                <section v-if="run.summary || run.error" class="card">
                    <p v-if="run.summary" class="text-ink">{{ run.summary }}</p>
                    <p v-if="run.error" class="mt-2 text-sm whitespace-pre-wrap text-red-700">{{ run.error }}</p>
                </section>

                <section v-if="run.fix || run.fixable" class="card">
                    <h2 class="card-title">Automatic fix</h2>
                    <template v-if="run.fix">
                        <p v-if="run.fix.status === 'queued' || run.fix.status === 'running'" class="hint" role="status">
                            Your model is working on a fix…
                        </p>
                        <p v-else-if="run.fix.status === 'no_fix'" class="hint">No fix was made.</p>
                        <p v-if="run.fix.summary" class="mt-2 text-sm">{{ run.fix.summary }}</p>
                        <p v-if="run.fix.error" class="text-fail mt-2 text-sm whitespace-pre-wrap">{{ run.fix.error }}</p>
                        <ul v-if="run.fix.files.length" class="text-ink-soft mt-2 font-mono text-xs break-all">
                            <li v-for="file in run.fix.files" :key="file">{{ file }}</li>
                        </ul>
                        <a v-if="run.fix.pullRequestUrl" :href="run.fix.pullRequestUrl" target="_blank" rel="noreferrer" class="btn-primary mt-4"
                            >Review the draft pull request</a
                        >
                    </template>
                    <Link v-if="run.fixable" :href="route('runs.fix.store', run.id)" method="post" as="button" class="btn-secondary mt-3"
                        >Try a fix</Link
                    >
                </section>

                <section v-if="run.steps.length" class="card">
                    <h2 class="card-title">What was checked</h2>
                    <ol class="divide-sunk mt-3 divide-y">
                        <li v-for="(step, index) in run.steps" :key="index" class="py-3">
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-ink text-sm font-medium">{{ step.title }}</span>
                                <StatusBadge :status="step.status" />
                            </div>
                            <p class="hint">{{ step.detail }}</p>
                            <a
                                v-if="screenshotUrl(step.screenshot)"
                                :href="screenshotUrl(step.screenshot)"
                                target="_blank"
                                rel="noreferrer"
                                class="text-sm underline"
                            >
                                Screenshot
                            </a>
                        </li>
                    </ol>
                </section>

                <section v-if="run.screenshots.length" class="card">
                    <h2 class="card-title">Screenshots</h2>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <a v-for="shot in run.screenshots" :key="shot.name" :href="shot.url" target="_blank" rel="noreferrer">
                            <img :src="shot.url" :alt="shot.name" loading="lazy" class="border-line rounded-md border" />
                            <span class="text-xs text-gray-500">{{ shot.name }}</span>
                        </a>
                    </div>
                </section>

                <section class="card">
                    <h2 class="card-title">{{ run.finished ? 'Log' : 'Live log' }}</h2>
                    <p v-if="run.log.length === 0" class="hint">{{ run.finished ? 'Nothing was logged.' : 'Waiting for the tester to start…' }}</p>
                    <ul v-else class="bg-ink text-sunk mt-3 max-h-96 space-y-1 overflow-auto rounded-md p-4 font-mono text-xs">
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
