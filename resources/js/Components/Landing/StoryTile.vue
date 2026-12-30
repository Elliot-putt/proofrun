<script setup lang="ts">
defineProps<{ index: number }>();
</script>

<template>
    <div class="tile">
        <template v-if="index === 0">
            <p class="tile-title">Pull request #128</p>
            <i class="tile-line w-4/5"></i>
            <i class="tile-line bg-pass/40 w-full"></i>
            <i class="tile-line bg-fail/40 w-3/5"></i>
            <i class="tile-line bg-pass/40 w-2/3"></i>
        </template>
        <template v-else-if="index === 1">
            <p class="tile-title">The plan</p>
            <p>☐ Add to basket</p>
            <p>☐ Apply SAVE10</p>
            <p>☐ Reload, check total</p>
        </template>
        <template v-else-if="index === 2">
            <p class="tile-title">Fresh container</p>
            <div class="tile-browser">
                <span class="text-pass">✓ staging.example.com</span>
                <span class="text-fail">✕ elsewhere.example</span>
            </div>
            <span class="tile-stray"></span>
        </template>
        <template v-else-if="index === 3">
            <p class="tile-title">Sign in</p>
            <p class="tile-chip">CRED_1_PASSWORD</p>
            <p class="text-ink-soft">↓ the browser fills in</p>
            <p class="tile-chip">••••••••••</p>
        </template>
        <template v-else>
            <p class="tile-title">Two tries</p>
            <p>Try 1 <span class="text-fail font-bold">✕</span></p>
            <p>Try 2, fresh page <span class="text-fail font-bold">✕</span></p>
            <p class="tile-chip !bg-fail-tint text-fail">proofrun: failed</p>
        </template>
    </div>
</template>
