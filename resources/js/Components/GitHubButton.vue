<script setup lang="ts">
defineProps<{ label: string }>();
</script>

<template>
    <a :href="route('github.redirect')" class="btn-secondary w-full">{{ label }}</a>
</template>
