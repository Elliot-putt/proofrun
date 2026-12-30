<script setup lang="ts">
import { computed, ref, useId } from 'vue';

const props = defineProps<{ text: string }>();

const long = computed(() => props.text.length > 700 || props.text.split('\n').length > 12);
const open = ref(false);
const id = useId();
</script>

<template>
    <div>
        <div :id="id" :class="{ 'max-h-44 overflow-hidden [mask-image:linear-gradient(black_60%,transparent)]': long && !open }">
            <slot />
        </div>
        <button
            v-if="long"
            type="button"
            class="text-brand mt-1 text-xs font-semibold"
            :aria-expanded="open"
            :aria-controls="id"
            @click="open = !open"
        >
            {{ open ? 'Show less' : 'Show all' }}
        </button>
    </div>
</template>
