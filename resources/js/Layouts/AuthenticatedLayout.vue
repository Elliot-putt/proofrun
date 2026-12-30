<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Sidebar from '@/Components/Sidebar.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

defineProps<{ wide?: boolean }>();

const page = usePage();
const menuOpen = ref(false);
onBeforeUnmount(router.on('navigate', () => (menuOpen.value = false)));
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
    <div class="min-h-screen bg-gray-50 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
        <aside
            class="border-line bg-card border-b lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:gap-6 lg:overflow-y-auto lg:border-r lg:border-b-0 lg:p-4"
        >
            <div class="flex items-center justify-between gap-3 px-4 py-3 lg:block lg:p-0">
                <Link href="/" aria-label="Proofrun home" class="lg:block lg:px-3 lg:pt-2"><ApplicationLogo /></Link>
                <button
                    type="button"
                    class="btn-secondary !px-3 !py-1.5 lg:hidden"
                    :aria-expanded="menuOpen"
                    aria-controls="app-menu"
                    @click="menuOpen = !menuOpen"
                >
                    {{ menuOpen ? 'Close' : 'Menu' }}
                </button>
            </div>
            <div
                id="app-menu"
                class="space-y-4 px-4 pb-4 lg:flex lg:flex-1 lg:flex-col lg:gap-6 lg:space-y-0 lg:p-0"
                :class="{ 'max-lg:hidden': !menuOpen }"
            >
                <nav class="flex flex-col gap-1" aria-label="Main">
                    <Link
                        v-for="link in links"
                        :key="link.name"
                        :href="route(link.name)"
                        class="rounded-lg px-3 py-2 text-sm font-semibold transition"
                        :class="route().current(link.match) ? 'bg-brand text-card' : 'text-ink-soft hover:bg-sunk hover:text-ink'"
                    >
                        {{ link.label }}
                    </Link>
                </nav>
                <Sidebar />
                <div class="border-line flex items-center justify-between gap-3 border-t px-3 pt-3 text-sm lg:mt-auto">
                    <Link :href="route('profile.edit')" class="min-w-0 truncate text-gray-700 hover:text-black">{{ user.name }}</Link>
                    <Link :href="route('logout')" method="post" as="button" class="shrink-0 text-gray-500 hover:text-black">Log out</Link>
                </div>
            </div>
        </aside>

        <div class="min-w-0">
            <header v-if="$slots.header" class="mx-auto px-4 pt-8 sm:px-8 xl:px-10" :class="wide ? 'max-w-[100rem]' : 'max-w-6xl'">
                <slot name="header" />
            </header>

            <main class="mx-auto space-y-6 px-4 py-8 sm:px-8 xl:px-10" :class="wide ? 'max-w-[100rem]' : 'max-w-6xl'">
                <p v-if="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                    {{ status }}
                </p>
                <p v-if="error" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ error }}</p>
                <slot />
            </main>
        </div>
    </div>
</template>
