<script setup lang="ts">
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <fieldset class="card grid min-w-0 gap-4 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-8">
        <div>
            <legend class="sr-only">{{ title }}</legend>
            <h2 class="card-title" aria-hidden="true">{{ title }}</h2>
            <p v-if="description" class="hint">{{ description }}</p>
        </div>
        <div class="grid min-w-0 content-start gap-4 md:grid-cols-2">
            <slot />
        </div>
    </fieldset>
</template>
