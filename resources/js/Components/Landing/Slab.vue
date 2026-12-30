<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{ depth?: number }>(), { depth: 12 });

const layers = computed(() => Array.from({ length: Math.ceil(props.depth / 1.5) }, (_, index) => index * 1.5));
</script>

<template>
    <div class="slab">
        <span
            v-for="layer in layers"
            :key="layer"
            class="slab-side"
            aria-hidden="true"
            :style="{ transform: `translateZ(${layer - depth}px)` }"
        ></span>
        <div class="slab-face"><slot /></div>
    </div>
</template>
