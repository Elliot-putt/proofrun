<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ checks: App.Data.Projects.ReadinessCheckData[] }>();
const emit = defineEmits<{ go: [tab: string] }>();

const tabs: Record<string, string> = { account: 'accounts', instructions: 'settings', deploy: 'deploy' };
const done = computed(() => props.checks.filter((check) => check.done).length);
const blocked = computed(() => props.checks.some((check) => check.required && !check.done));
</script>

<template>
    <section class="run-card run-result p-4 sm:p-6" aria-labelledby="setup">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="setup" class="text-2xl font-bold">
                <span class="highlight">{{ blocked ? 'Finish setting up to test' : 'Ready to test' }}</span>
            </h2>
            <p class="font-hand text-brand -rotate-2 text-2xl">{{ done }} of {{ checks.length }} done</p>
        </div>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            <li v-for="check in checks.filter((item) => !item.done)" :key="check.key" class="run-card flex items-center gap-3 p-3">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 text-sm font-bold">
                        {{ check.label }}
                        <span
                            class="rounded-full px-2 py-0.5 text-xs font-semibold"
                            :class="check.required ? 'bg-fail-tint text-fail' : 'bg-sunk text-ink-soft'"
                            >{{ check.required ? 'Needed' : 'Recommended' }}</span
                        >
                    </p>
                    <p class="text-ink-soft mt-0.5 text-xs">{{ check.detail }}</p>
                </div>
                <button
                    v-if="tabs[check.key]"
                    type="button"
                    class="btn-secondary btn-sm shrink-0"
                    :aria-label="`Set up: ${check.label}`"
                    @click="emit('go', tabs[check.key])"
                >
                    Set up
                </button>
                <Link v-else :href="route('connections.index')" class="btn-secondary btn-sm shrink-0" :aria-label="`Set up: ${check.label}`"
                    >Set up</Link
                >
            </li>
        </ul>
    </section>
</template>
