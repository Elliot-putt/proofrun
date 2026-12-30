<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ wide?: boolean }>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const status = computed(() => page.props.flash.status);
const error = computed(() => page.props.flash.error);

const links = [
    { name: 'dashboard', label: 'Dashboard', match: 'dashboard' },
    { name: 'runs.index', label: 'Runs', match: 'runs.*' },
    { name: 'projects.index', label: 'Projects', match: 'projects.*' },
    { name: 'connections.index', label: 'Connections', match: 'connections.*' },
];
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <nav class="border-b border-gray-200 bg-white">
            <div class="mx-auto flex flex-wrap items-center justify-between gap-3 px-4 py-3 lg:px-6" :class="{ 'max-w-6xl': !wide }">
                <div class="flex flex-wrap items-center gap-6">
                    <Link href="/" aria-label="Proofrun home"><ApplicationLogo /></Link>
                    <Link
                        v-for="link in links"
                        :key="link.name"
                        :href="route(link.name)"
                        class="rounded-full px-3 py-1.5 text-sm font-semibold transition"
                        :class="route().current(link.match) ? 'bg-brand text-card' : 'text-ink-soft hover:bg-sunk hover:text-ink'"
                    >
                        {{ link.label }}
                    </Link>
                </div>
                <div class="flex items-center gap-4 text-sm">
                    <Link :href="route('profile.edit')" class="text-gray-700 hover:text-black">{{ user.name }}</Link>
                    <Link :href="route('logout')" method="post" as="button" class="text-gray-500 hover:text-black">Log out</Link>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="mx-auto px-4 pt-6 lg:px-6" :class="{ 'max-w-6xl': !wide }">
            <slot name="header" />
        </header>

        <main class="mx-auto space-y-6 px-4 py-5 lg:px-6" :class="{ 'max-w-6xl': !wide }">
            <p v-if="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ status }}</p>
            <p v-if="error" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ error }}</p>
            <slot />
        </main>
    </div>
</template>
