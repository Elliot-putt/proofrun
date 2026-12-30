<script setup lang="ts">
import { repository, safety } from '@/landing/links';
import { Link } from '@inertiajs/vue3';

defineProps<{ canLogin?: boolean }>();
</script>

<template>
    <footer class="border-line border-t">
        <div class="text-ink-soft mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm sm:px-6">
            <p>Proofrun · MIT licensed</p>
            <nav aria-label="Footer" class="flex gap-5">
                <a :href="repository" class="hover:text-ink">GitHub</a>
                <a :href="safety" class="hover:text-ink">Safety</a>
                <Link v-if="canLogin" :href="route('login')" class="hover:text-ink">Sign in</Link>
            </nav>
        </div>
    </footer>
</template>
