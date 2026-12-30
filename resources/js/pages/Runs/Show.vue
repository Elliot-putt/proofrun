<script setup lang="ts">
import Conversation from '@/Components/Conversation.vue';
import Gallery from '@/Components/Run/Gallery.vue';
import Lightbox from '@/Components/Run/Lightbox.vue';
import RawLog from '@/Components/Run/RawLog.vue';
import SidePanel from '@/Components/Run/SidePanel.vue';
import Steps from '@/Components/Run/Steps.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { runName } from '@/utils/format';
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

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

const viewing = ref<string | null>(null);
</script>

<template>
    <Head title="Test run" />

    <AuthenticatedLayout wide>
        <template #header>
            <Link :href="route('runs.index')" class="hover:text-ink text-sm text-gray-500">← All runs · {{ run.project.name }}</Link>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="page-title min-w-0 [overflow-wrap:anywhere]">{{ runName(run) }}</h1>
                <StatusBadge :status="run.status" :label="run.statusLabel" />
            </div>
        </template>

        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            <SidePanel :run="run" class="xl:order-last" />

            <div class="min-w-0 space-y-5">
                <section v-if="run.status === 'awaiting_deploy'" class="card">
                    <p class="text-ink-soft text-sm">Merged and waiting for your deploy call. If it is already live, start the test now.</p>
                    <Link :href="route('runs.release', run.id)" method="post" as="button" class="btn-primary mt-4">It is deployed, test it</Link>
                </section>

                <section v-if="run.summary || run.error" class="card !p-4 [overflow-wrap:anywhere] sm:!p-6" aria-label="Result">
                    <p class="eyebrow">Result</p>
                    <p v-if="run.summary" class="text-ink mt-1">{{ run.summary }}</p>
                    <p v-if="run.error" class="text-fail mt-2 text-sm whitespace-pre-wrap">{{ run.error }}</p>
                </section>

                <Steps v-if="run.steps.length" :steps="run.steps" :screenshots="run.screenshots" @view="viewing = $event" />
                <Gallery v-if="run.screenshots.length" :screenshots="run.screenshots" :steps="run.steps" @view="viewing = $event" />
                <Conversation
                    :events="transcript"
                    :finished="run.finished"
                    :download="route('runs.transcript', run.id)"
                    :started-at="run.startedAt ?? run.createdAt"
                    :screenshots="run.screenshots"
                    @view="viewing = $event"
                />
                <RawLog :log="run.log" :finished="run.finished" />
            </div>
        </div>

        <Lightbox v-model="viewing" :screenshots="run.screenshots" :steps="run.steps" />
    </AuthenticatedLayout>
</template>
