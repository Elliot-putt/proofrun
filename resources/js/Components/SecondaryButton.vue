<template>
    <button :type="type" :disabled="disabled" :class="buttonClasses" v-bind="$attrs">
        <slot />
    </button>
</template>

<script setup lang="ts">
import { computed, type PropType } from 'vue';

defineProps({
    type: {
        type: String as PropType<'button' | 'submit' | 'reset'>,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const buttonClasses = computed(() => {
    return 'btn-secondary';
});
</script>
