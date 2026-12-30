<script setup lang="ts">
import { useClipboard } from '@vueuse/core';

const props = defineProps<{ text: string }>();

const { copy, copied } = useClipboard({ copiedDuring: 2000, legacy: true });
</script>

<template>
    <button type="button" class="btn-secondary" @click="copy(props.text)">{{ copied ? 'Copied' : 'Copy' }}</button>
</template>
