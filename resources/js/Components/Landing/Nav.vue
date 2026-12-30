<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { repository } from '@/landing/links';
import { Link } from '@inertiajs/vue3';

defineProps<{ canLogin?: boolean; canRegister?: boolean }>();
</script>

<template>
    <header class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
        <a href="/" aria-label="Proofrun home" class="rounded-md"><ApplicationLogo /></a>
        <nav aria-label="Main" class="text-ink-soft flex items-center gap-3 text-sm font-medium sm:gap-6">
            <a href="#how-it-works" class="hover:text-ink hidden md:inline">How it works</a>
            <a :href="repository" class="hover:text-ink hidden sm:inline">GitHub</a>
            <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn-primary">Dashboard</Link>
            <template v-else>
                <Link v-if="canLogin" :href="route('login')" class="hover:text-ink whitespace-nowrap">Sign in</Link>
                <Link v-if="canRegister" :href="route('register')" class="btn-primary !px-3 whitespace-nowrap sm:!px-4">Get started</Link>
            </template>
        </nav>
    </header>
</template>
