<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="py-16 text-center">
                <h1 class="text-4xl font-bold text-gray-900 sm:text-5xl md:text-6xl">
                    {{ appName }}
                </h1>
                <p class="mx-auto mt-3 max-w-md text-base text-gray-500 sm:text-lg md:mt-5 md:max-w-3xl md:text-xl">
                    End-to-end tests that run themselves after you deploy. An AI reads the change, opens a real browser and proves it works.
                </p>
                <div class="mx-auto mt-5 max-w-md sm:flex sm:justify-center md:mt-8">
                    <div class="rounded-md shadow-sm">
                        <Link
                            :href="route('login')"
                            class="flex w-full items-center justify-center rounded-md border border-transparent bg-black px-8 py-3 text-base font-medium text-white hover:bg-gray-800 md:px-10 md:py-4 md:text-lg"
                        >
                            Get started
                        </Link>
                    </div>
                    <div class="mt-3 rounded-md shadow-sm sm:mt-0 sm:ml-3">
                        <Link
                            :href="route('register')"
                            class="flex w-full items-center justify-center rounded-md border border-transparent bg-white px-8 py-3 text-base font-medium text-gray-700 hover:bg-gray-50 md:px-10 md:py-4 md:text-lg"
                        >
                            Sign up
                        </Link>
                    </div>
                </div>
            </div>

            <div class="py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="text-center">
                        <h2 class="text-3xl font-bold text-gray-900">How it works</h2>
                        <p class="mt-4 text-lg text-gray-600">From merged pull request to screenshots, without writing a test.</p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="overflow-hidden rounded-lg bg-white shadow-xs">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900">Merge and deploy</h3>
                                <p class="mt-2 text-gray-600">Connect a repository and have your pipeline tell Proofrun when the change is live.</p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-lg bg-white shadow-xs">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900">A real browser</h3>
                                <p class="mt-2 text-gray-600">
                                    OpenCode drives Chromium in a container in your own Cloudflare account, signing in as the roles you name.
                                </p>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-lg bg-white shadow-xs">
                            <div class="p-6">
                                <h3 class="text-lg font-medium text-gray-900">A clear verdict</h3>
                                <p class="mt-2 text-gray-600">
                                    Pass, fail or could not test, with steps and screenshots, posted on the pull request.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const appName = computed(() => page.props.appName ?? 'Proofrun');
</script>
