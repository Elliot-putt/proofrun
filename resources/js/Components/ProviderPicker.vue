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
                class="text-ink has-focus-visible:ring-ink flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-3 text-sm font-medium transition has-focus-visible:ring-2"
                :class="model === provider.value ? 'border-ink bg-paper ring-ink ring-1' : 'border-line hover:border-edge'"
            >
                <input v-model="model" type="radio" name="provider" :value="provider.value" class="sr-only" />
                <ProviderIcon :name="provider.value" class="text-xl" />
                <span class="leading-tight">{{ provider.label }}</span>
            </label>
        </div>
    </fieldset>
</template>
