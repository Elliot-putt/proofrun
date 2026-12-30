<script setup lang="ts">
import { runName } from '@/Components/Dashboard/types';
import StatusBadge from '@/Components/StatusBadge.vue';
import { Link, usePage, usePoll } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Status {
    running: number;
    queued: number;
    waiting: number;
    failed: number;
    runner: boolean;
    model: boolean;
    github: boolean;
    latest: { id: string; status: string; statusLabel: string; pullRequestNumber: number | null; title: string | null } | null;
}

const page = usePage();
const status = computed(() => (page.props as unknown as { sidebar: Status }).sidebar);

usePoll(15000, { only: ['sidebar'] });

const counts = computed(() => [
    { label: 'Testing now', value: status.value.running, dot: 'bg-brand', live: true, query: { status: 'running' } },
    { label: 'Queued', value: status.value.queued, dot: 'bg-brand', query: { status: 'queued' } },
    { label: 'Not deployed', value: status.value.waiting, dot: 'bg-waiting', query: { status: 'awaiting_deploy' } },
    { label: 'Failed today', value: status.value.failed, dot: 'bg-fail', query: { status: 'failed', since: '24h', on: 'finished' } },
]);
const services = computed(() => [
    { label: 'GitHub', ready: status.value.github },
    { label: 'Runner', ready: status.value.runner },
    { label: 'AI model', ready: status.value.model },
]);
</script>

<template>
    <div class="space-y-6">
        <section aria-label="Run status">
            <h2 class="text-ink-soft px-3 font-sans text-[0.65rem] font-semibold tracking-[0.2em] uppercase">Right now</h2>
            <ul class="mt-2 space-y-1">
                <li v-for="count in counts" :key="count.label">
                    <Link :href="route('runs.index', count.query)" class="hover:bg-sunk flex items-center gap-2.5 rounded-lg px-3 py-1.5 text-sm">
                        <span
                            class="h-2 w-2 rounded-full"
                            :class="[count.value ? count.dot : 'bg-line', { 'motion-safe:animate-pulse': count.live && count.value }]"
                        ></span>
                        <span class="flex-1">{{ count.label }}</span>
                        <span class="font-display text-base font-bold tabular-nums" :class="{ 'text-ink-soft opacity-50': !count.value }">
                            {{ count.value }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="status.latest" aria-label="Latest run">
            <h2 class="text-ink-soft px-3 font-sans text-[0.65rem] font-semibold tracking-[0.2em] uppercase">Latest run</h2>
            <Link :href="route('runs.show', status.latest.id)" class="border-line bg-paper hover:bg-sunk mt-2 block rounded-xl border p-3">
                <span class="block truncate text-sm font-semibold">{{ runName(status.latest) }}</span>
                <StatusBadge class="mt-1.5" :status="status.latest.status" :label="status.latest.statusLabel" />
            </Link>
        </section>

        <section aria-label="Connections">
            <h2 class="text-ink-soft px-3 font-sans text-[0.65rem] font-semibold tracking-[0.2em] uppercase">Set up</h2>
            <ul class="mt-2">
                <li v-for="service in services" :key="service.label">
                    <Link :href="route('connections.index')" class="hover:bg-sunk flex items-center justify-between rounded-lg px-3 py-1.5 text-sm">
                        <span>{{ service.label }}</span>
                        <span class="text-xs font-semibold" :class="service.ready ? 'text-pass' : 'text-waiting'">
                            {{ service.ready ? '✓ ready' : 'missing' }}
                        </span>
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
