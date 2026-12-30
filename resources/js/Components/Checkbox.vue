<template>
    <input
        :id="id"
        :name="name"
        :value="value"
        :checked="checked"
        :class="checkboxClasses"
        type="checkbox"
        @change="$emit('update:checked', ($event.target as HTMLInputElement).checked)"
        v-bind="$attrs"
    />
</template>

<script setup lang="ts">
import { computed } from 'vue';

defineProps({
    id: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: null,
    },
    value: {
        type: [String, Number, Boolean],
        default: null,
    },
    checked: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:checked']);

const checkboxClasses = computed(() => {
    return 'rounded-sm border-edge text-brand focus:border-brand focus:ring-brand0';
});
</script>
