<script setup lang="ts">
import ProviderIcon from '@/Components/ProviderIcon.vue';

defineProps<{ providers: { value: string; label: string }[] }>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <fieldset>
        <legend class="field-label">Provider</legend>
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
            <label
                v-for="provider in providers"
                :key="provider.value"
                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-3 text-sm font-medium text-gray-900 transition has-focus-visible:ring-2 has-focus-visible:ring-black"
                :class="model === provider.value ? 'border-black bg-gray-50 ring-1 ring-black' : 'border-gray-200 hover:border-gray-400'"
            >
                <input v-model="model" type="radio" name="provider" :value="provider.value" class="sr-only" />
                <ProviderIcon :name="provider.value" class="text-xl" />
                <span class="leading-tight">{{ provider.label }}</span>
            </label>
        </div>
    </fieldset>
</template>
