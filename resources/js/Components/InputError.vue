<script setup lang="ts">
defineProps<{ message?: string }>();
</script>

<template>
    <span v-if="message" class="block text-sm text-red-600" role="alert">{{ message }}</span>
</template>
