<script setup lang="ts">
import Notice from '@/Components/Notice.vue';
import { Link, router, usePoll } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{ project: App.Data.Projects.ProjectData; hasModel: boolean }>();

const emit = defineEmits<{ use: [instructions: string] }>();

const writing = computed(() => props.project.instructions_status === 'writing');
const { start, stop } = usePoll(3000, { only: ['project'] }, { autoStart: false });

watch(writing, (value) => (value ? start() : stop()), { immediate: true });

const generate = () => router.post(route('projects.instructions.store', props.project.id), {}, { preserveScroll: true, preserveState: true });
</script>

<template>
    <div class="md:col-span-2">
        <template v-if="hasModel">
            <button type="button" class="btn-secondary btn-sm" :disabled="writing" @click="generate">
                {{ writing ? 'Reading your repository…' : 'Generate from your repository' }}
            </button>
            <p class="hint">Your AI model reads the code and drafts how to get around the app. You check it before saving.</p>
        </template>
        <p v-else class="hint">
            <Link :href="route('connections.index')" class="text-ink font-medium underline">Add an AI model first</Link> to generate these from your
            repository.
        </p>

        <Notice v-if="project.instructions_status === 'failed'" tone="warning" class="mt-3">
            Could not write instructions: {{ project.instructions_error }}
        </Notice>
        <div v-if="project.instructions_status === 'ready' && project.instructions_draft" class="border-line bg-sunk mt-3 rounded-lg border p-3">
            <p class="text-sm font-semibold">Draft from your repository</p>
            <pre class="mt-2 max-h-72 overflow-auto font-sans text-sm whitespace-pre-wrap">{{ project.instructions_draft }}</pre>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <button type="button" class="btn-primary btn-sm" @click="emit('use', project.instructions_draft)">Put it in the box</button>
                <Link
                    :href="route('projects.instructions.destroy', project.id)"
                    method="delete"
                    as="button"
                    preserve-scroll
                    class="btn-secondary btn-sm"
                    >Dismiss</Link
                >
            </div>
        </div>
    </div>
</template>
