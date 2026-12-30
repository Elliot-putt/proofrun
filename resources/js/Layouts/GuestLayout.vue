<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gray-50 pt-6 sm:justify-center sm:pt-0">
        <div>
            <Link href="/" aria-label="Proofrun home">
                <ApplicationLogo class="!text-3xl" />
            </Link>
        </div>

        <div class="mt-6 w-full overflow-hidden border border-gray-200 bg-white px-6 py-6 sm:max-w-md sm:rounded-xl">
            <p v-if="$page.props.flash.error" class="bg-fail-tint text-fail mb-4 rounded-lg px-3 py-2 text-sm" role="alert">
                {{ $page.props.flash.error }}
            </p>
            <slot />
        </div>
    </div>
</template>
