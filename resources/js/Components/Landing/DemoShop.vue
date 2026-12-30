<script setup lang="ts">
import type { DemoState } from '@/landing/demo';

defineProps<{ state: DemoState }>();
</script>

<template>
    <div class="shop">
        <div class="shop-url">staging.example.com/{{ state.screen === 'shop' ? 'basket' : 'login' }}</div>
        <div v-if="state.screen === 'login'" class="shop-page">
            <p class="shop-title" style="top: 16%">Corner Shop</p>
            <div class="shop-field" style="top: 34%">
                <span v-if="state.username">••••••••••••</span>
                <span v-else class="shop-placeholder">Email</span>
            </div>
            <div class="shop-field" style="top: 51%">
                <span v-if="state.password">••••••••</span>
                <span v-else class="shop-placeholder">Password</span>
            </div>
            <div class="shop-button" style="top: 68%; left: 27%; width: 46%">Sign in</div>
        </div>
        <div v-else-if="state.screen === 'shop'" class="shop-page">
            <div class="shop-product">
                <svg viewBox="0 0 60 60" class="h-2/3 w-2/3">
                    <path d="M14 22H46L50 52H10Z" fill="#FFD84D" />
                    <path d="M22 26V18a8 8 0 0 1 16 0v8" fill="none" stroke="#24211d" stroke-width="3" stroke-linecap="round" />
                </svg>
            </div>
            <p class="shop-text" style="top: 56%; left: 8%">Canvas tote · £24.00</p>
            <div class="shop-button" style="top: 68%; left: 8%; width: 36%">{{ state.added ? 'Added' : 'Add to basket' }}</div>
            <p class="shop-title" style="top: 12%; left: 53%; width: auto">Basket</p>
            <p class="shop-text" style="top: 24%; left: 53%">{{ state.added ? '1 × Canvas tote' : 'Nothing here yet' }}</p>
            <div class="shop-field" style="top: 53%; left: 53%; width: 27%">
                <span v-if="state.code">{{ state.code }}</span>
                <span v-else class="shop-placeholder">Code</span>
            </div>
            <div class="shop-button" style="top: 53%; left: 82%; width: 15%">Apply</div>
            <p v-if="state.applied" class="shop-text text-pass" style="top: 68%; left: 53%">SAVE10 · −£2.40</p>
            <p class="shop-total" style="top: 80%; left: 53%">
                Total
                <span :key="String(state.applied) + String(state.added)" class="shop-bump">{{
                    state.applied ? '£21.60' : state.added ? '£24.00' : '£0.00'
                }}</span>
            </p>
        </div>
        <div v-if="state.reloading" class="shop-reload"><span class="flip-spinner"></span></div>
        <span v-if="state.shots" :key="state.shots" class="shop-flash"></span>
        <div class="shop-cursor" :style="{ transform: `translate(${state.cursor[0]}%, ${state.cursor[1]}%)` }">
            <span v-if="state.press" :key="state.press" class="shop-ripple"></span>
            <svg viewBox="0 0 20 24">
                <path d="M2 2V19L7 15L10 22L13.500 20.500L10.500 14H17Z" fill="#24211d" stroke="#fffdf9" stroke-width="1.5" />
            </svg>
        </div>
    </div>
</template>
