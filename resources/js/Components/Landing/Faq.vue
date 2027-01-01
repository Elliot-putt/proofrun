<script setup lang="ts">
defineProps<{ items: App.Data.Seo.FaqData[] }>();
</script>

<template>
    <section id="faq" class="mx-auto max-w-3xl px-4 py-24 sm:px-6" aria-labelledby="faq-title">
        <h2 id="faq-title" class="text-3xl font-bold sm:text-5xl">Questions, answered</h2>
        <div class="mt-10 space-y-3">
            <details v-for="item in items" :key="item.question" class="card !p-4">
                <summary class="cursor-pointer">
                    <h3 class="font-display inline text-lg font-bold">{{ item.question }}</h3>
                </summary>
                <p class="text-ink-soft mt-3">{{ item.answer }}</p>
            </details>
        </div>
    </section>
</template>
