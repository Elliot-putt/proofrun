<script setup lang="ts">
import StepMark from '@/Components/Run/StepMark.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { fixBadges } from '@/utils/fix';
import { duration } from '@/utils/format';
import { money } from '@/utils/money';
import { Link } from '@inertiajs/vue3';
import { useMounted } from '@vueuse/core';
import { computed } from 'vue';

const props = defineProps<{ run: App.Data.Runs.RunDetailData }>();

const mounted = useMounted();
const when = (iso: string | null) =>
    iso && mounted.value ? new Date(iso).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
const github = computed(() => `https://github.com/${props.run.repository}`);

const jump = (index: number) => {
    const step = document.getElementById(`step-${index}`);

    step?.scrollIntoView({ block: 'start' });
    step?.focus({ preventScroll: true });
};
</script>

<template>
    <aside class="min-w-0 space-y-4 xl:sticky xl:top-4 xl:max-h-[calc(100vh-2rem)] xl:overflow-y-auto" aria-label="Run details">
        <section class="run-card p-4">
            <p class="font-display text-xl font-bold"><span class="highlight">Verdict</span></p>
            <p class="mt-1"><StatusBadge :status="run.status" :label="run.statusLabel" class="!text-sm" /></p>
            <dl class="mt-4 grid grid-cols-2 gap-x-3 gap-y-3 text-sm [overflow-wrap:anywhere] md:grid-cols-4 xl:grid-cols-2">
                <div class="col-span-2">
                    <dt class="eyebrow">Project</dt>
                    <dd>
                        <Link :href="route('projects.show', run.project.id)" class="text-brand underline">{{ run.project.name }}</Link>
                    </dd>
                </div>
                <div>
                    <dt class="eyebrow">Pull request</dt>
                    <dd>
                        <a
                            v-if="run.pullRequestNumber"
                            :href="`${github}/pull/${run.pullRequestNumber}`"
                            target="_blank"
                            rel="noreferrer"
                            class="text-brand underline"
                            >#{{ run.pullRequestNumber }}</a
                        >
                        <template v-else>None</template>
                    </dd>
                </div>
                <div>
                    <dt class="eyebrow">Commit</dt>
                    <dd>
                        <a
                            v-if="run.commit"
                            :href="`${github}/commit/${run.commit}`"
                            target="_blank"
                            rel="noreferrer"
                            class="text-brand font-mono underline"
                            >{{ run.commit }}</a
                        >
                        <template v-else>—</template>
                    </dd>
                </div>
                <div>
                    <dt class="eyebrow">Started by</dt>
                    <dd>{{ run.triggerLabel }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">Took</dt>
                    <dd>{{ duration(run.seconds) }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">Created</dt>
                    <dd>{{ when(run.createdAt) }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">Started</dt>
                    <dd>{{ when(run.startedAt) }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">Finished</dt>
                    <dd>{{ when(run.finishedAt) }}</dd>
                </div>
                <div>
                    <dt class="eyebrow">AI cost (estimate)</dt>
                    <dd>
                        {{ money(run.cost) }}<template v-if="run.fixCost.sessions"><br />Fixing {{ money(run.fixCost) }}</template>
                    </dd>
                </div>
            </dl>
            <Link
                v-if="run.finished"
                :href="route('projects.runs.store', run.project.id)"
                method="post"
                :data="{ pull_request_number: run.pullRequestNumber }"
                as="button"
                class="btn-secondary mt-4 w-full"
            >
                Run again
            </Link>
        </section>

        <section v-if="run.fix || run.fixable" class="run-card p-4 [overflow-wrap:anywhere]" aria-labelledby="fix">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="fix" class="card-title">Automatic fix</h2>
                <StatusBadge v-if="run.fix" :status="fixBadges[run.fix.status].tone" :label="fixBadges[run.fix.status].label" />
            </div>
            <template v-if="run.fix">
                <p v-if="run.fix.status === 'queued' || run.fix.status === 'running'" class="hint" role="status">Your model is working on a fix…</p>
                <p v-if="run.fix.summary" class="mt-2 text-sm">{{ run.fix.summary }}</p>
                <p v-if="run.fix.error" class="text-fail mt-2 text-sm whitespace-pre-wrap">{{ run.fix.error }}</p>
                <details v-if="run.fix.files.length" class="mt-2">
                    <summary class="text-ink-soft cursor-pointer text-xs font-semibold">
                        {{ run.fix.files.length }} {{ run.fix.files.length === 1 ? 'file' : 'files' }} changed
                    </summary>
                    <ul class="text-ink-soft mt-1 space-y-1 font-mono text-xs break-all">
                        <li v-for="file in run.fix.files" :key="file">{{ file }}</li>
                    </ul>
                </details>
                <a v-if="run.fix.pullRequestUrl" :href="run.fix.pullRequestUrl" target="_blank" rel="noreferrer" class="btn-primary mt-3 w-full"
                    >Review the draft pull request</a
                >
            </template>
            <Link v-if="run.fixable" :href="route('runs.fix.store', run.id)" method="post" as="button" class="btn-secondary mt-3 w-full"
                >Try a fix</Link
            >
        </section>

        <nav v-if="run.steps.length" class="run-card hidden p-4 xl:block" aria-label="Steps">
            <p class="font-display text-xl font-bold"><span class="highlight">Steps</span></p>
            <ol class="mt-2 space-y-1">
                <li v-for="(step, index) in run.steps" :key="index">
                    <button type="button" class="hover:bg-sunk flex w-full items-start gap-2 rounded-lg p-1.5 text-left text-sm" @click="jump(index)">
                        <StepMark :status="step.status" />
                        <span class="min-w-0 flex-1 [overflow-wrap:anywhere]">{{ step.title }}</span>
                    </button>
                </li>
            </ol>
        </nav>
    </aside>
</template>
