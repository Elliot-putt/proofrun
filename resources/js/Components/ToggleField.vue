<script setup lang="ts">
defineProps<{ label: string; hint?: string }>();

const checked = defineModel<boolean>({ required: true });
</script>

<template>
    <label class="flex items-start gap-3 md:col-span-2">
        <input v-model="checked" type="checkbox" class="border-edge text-brand focus:ring-brand mt-0.5 rounded" />
        <span class="min-w-0">
            <span class="text-ink block text-sm font-medium">{{ label }}</span>
            <span v-if="hint" class="hint block">{{ hint }}</span>
        </span>
    </label>
</template>
