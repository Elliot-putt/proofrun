<script setup lang="ts">
import InputError from '@/Components/InputError.vue';

defineProps<{ label: string; hint?: string; error?: string }>();
</script>

<template>
    <label class="field-label">
        {{ label }}
        <slot />
        <span v-if="hint" class="hint block font-normal">{{ hint }}</span>
        <InputError :message="error" />
    </label>
</template>
