<script setup lang="ts">
import { money } from '@/utils/money';

defineProps<{ spend: App.Data.Costs.SpendData }>();
</script>

<template>
    <section class="card">
        <h2 class="card-title">AI cost (estimate)</h2>
        <dl class="mt-3 flex flex-wrap gap-x-10 gap-y-3">
            <div>
                <dt class="text-ink-soft text-sm">Last 7 days</dt>
                <dd class="font-display text-2xl">{{ money(spend.week) }}</dd>
            </div>
            <div>
                <dt class="text-ink-soft text-sm">All time</dt>
                <dd class="font-display text-2xl">{{ money(spend.allTime) }}</dd>
            </div>
        </dl>
        <p class="hint">Testing, fixing and instruction drafts, converted from US dollars. Your provider’s bill is the exact figure.</p>
    </section>
</template>
