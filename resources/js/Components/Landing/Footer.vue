<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{ canLogin?: boolean }>();
</script>

<template>
    <footer class="border-line border-t">
        <div class="text-ink-soft mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm sm:px-6">
            <p>Proofrun</p>
            <nav aria-label="Footer" class="flex flex-wrap gap-5">
                <Link :href="route('how-it-works')" class="hover:text-ink">How it works</Link>
                <a href="/#faq" class="hover:text-ink">FAQ</a>
                <Link v-if="canLogin" :href="route('login')" class="hover:text-ink">Sign in</Link>
            </nav>
        </div>
    </footer>
</template>
