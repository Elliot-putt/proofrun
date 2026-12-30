<script setup lang="ts">
import anthropic from '@lobehub/icons-static-svg/icons/claude-color.svg?raw';
import bedrock from '@lobehub/icons-static-svg/icons/bedrock-color.svg?raw';
import cloudflare from '@lobehub/icons-static-svg/icons/cloudflare-color.svg?raw';
import deepseek from '@lobehub/icons-static-svg/icons/deepseek-color.svg?raw';
import github from '@lobehub/icons-static-svg/icons/github.svg?raw';
import google from '@lobehub/icons-static-svg/icons/gemini-color.svg?raw';
import groq from '@lobehub/icons-static-svg/icons/groq.svg?raw';
import mistral from '@lobehub/icons-static-svg/icons/mistral-color.svg?raw';
import openai from '@lobehub/icons-static-svg/icons/openai.svg?raw';
import openrouter from '@lobehub/icons-static-svg/icons/openrouter.svg?raw';
import xai from '@lobehub/icons-static-svg/icons/xai.svg?raw';

defineProps<{ name: string }>();

const icons: Record<string, string> = {
    anthropic,
    'amazon-bedrock': bedrock,
    'cloudflare-workers-ai': cloudflare,
    cloudflare,
    deepseek,
    github,
    google,
    groq,
    mistral,
    openai,
    openrouter,
    xai,
};
</script>

<template>
    <span aria-hidden="true" class="inline-flex shrink-0 text-gray-900 [&>svg]:h-[1em] [&>svg]:w-[1em]" v-html="icons[name]"></span>
</template>
