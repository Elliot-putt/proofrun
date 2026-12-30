<script setup lang="ts">
import { clamp, span } from '@/composables/landing/pinned';
import { computed } from 'vue';

const props = defineProps<{ index: number; t: number; failed: boolean; name: string; detail: string }>();

const code = 'SAVE10';
const done = computed(() => span(props.t, 0.82, 1));
const active = computed(() => props.t > 0 && props.t < 1);
const red = computed(() => props.failed && props.index > 1);
const typed = computed(() => code.slice(0, Math.round(span(props.t, 0.2, 0.55) * code.length)));
const cursor = computed(() => {
    const toField = span(props.t, 0, 0.2);
    const toButton = span(props.t, 0.55, 0.7);

    return `translate(${190 - toField * 90 + toButton * 58} ${138 - toField * 74})`;
});
const click = computed(() => clamp((props.t - 0.7) / 0.14));
const deploy = computed(() => span(props.t, 0.05, 0.75));
const live = computed(() => span(props.t, 0.75, 0.9));
const slide = computed(() => span(props.t, 0, 0.4));
const label = computed(() => span(props.t, 0.6, 0.8));
</script>

<template>
    <li class="flow-card" :class="{ 'is-active': active, 'is-done': done === 1, 'is-failed': red }">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-brand font-mono text-xs">0{{ index + 1 }}</p>
                <h3 class="font-display text-2xl font-bold">{{ name }}</h3>
                <p class="text-ink-soft text-sm">{{ detail }}</p>
            </div>
            <svg viewBox="0 0 48 48" class="flow-badge" aria-hidden="true">
                <circle cx="24" cy="24" r="15" class="flow-ring" />
                <circle cx="24" cy="24" :r="15 * span(t, 0.82, 0.92)" class="flow-disc" />
                <path
                    class="flow-mark"
                    :d="red ? 'M18 18L30 30M30 18L18 30' : 'M16.500 24.500L22 30L32 18.500'"
                    pathLength="1"
                    :stroke-dashoffset="1 - span(t, 0.88, 1)"
                    :opacity="done > 0.4 ? 1 : 0"
                />
                <g v-if="done > 0 && done < 1" class="flow-burst" :opacity="1 - done">
                    <path v-for="ray in 8" :key="ray" :d="`M24 ${7 - done * 6}V${3 - done * 8}`" :transform="`rotate(${ray * 45} 24 24)`" />
                </g>
            </svg>
        </div>

        <svg viewBox="0 0 220 160" class="flow-art" aria-hidden="true">
            <template v-if="index === 0">
                <path d="M16 118H204" class="art-line" />
                <path d="M46 118C70 118 66 48 96 48H128C158 48 154 118 178 118" class="art-ghost" />
                <path
                    d="M46 118C70 118 66 48 96 48H128C158 48 154 118 178 118"
                    class="art-branch"
                    pathLength="1"
                    :stroke-dashoffset="1 - span(t, 0, 0.75)"
                />
                <circle cx="46" cy="118" r="7" class="art-node" />
                <circle cx="96" cy="48" :r="7 * span(t, 0.2, 0.3)" class="art-node" />
                <circle cx="128" cy="48" :r="7 * span(t, 0.4, 0.5)" class="art-node" />
                <circle cx="178" cy="118" :r="7 + span(t, 0.75, 0.9) * 6" :class="t > 0.75 ? 'art-merged' : 'art-node'" />
                <circle v-if="t > 0.75 && t < 1" cx="178" cy="118" :r="14 + (t - 0.75) * 90" class="art-wave" :opacity="1 - (t - 0.75) * 4" />
                <text x="16" y="144">main</text>
                <text x="94" y="32">#128</text>
            </template>

            <template v-else-if="index === 1">
                <g v-for="(line, row) in ['build', 'upload', 'release']" :key="line" :opacity="0.25 + span(t, row * 0.22, row * 0.22 + 0.15) * 0.75">
                    <circle cx="28" :cy="24 + row * 24" r="4" :class="t > row * 0.22 + 0.2 ? 'art-ok' : 'art-wait'" />
                    <text x="42" :y="28 + row * 24">{{ line }}</text>
                </g>
                <rect x="20" y="96" width="180" height="12" rx="6" class="art-track" />
                <rect x="20" y="96" :width="12 + deploy * 168" height="12" rx="6" :class="live > 0.5 ? 'art-ok' : 'art-fill'" />
                <g :transform="`translate(110 134) scale(${0.9 + live * 0.1})`">
                    <rect x="-36" y="-13" width="72" height="26" rx="13" :class="live > 0.5 ? 'art-pill-ok' : 'art-pill'" />
                    <circle cx="-17" cy="0" r="4" :class="live > 0.5 ? 'art-ok' : 'art-wait'" />
                    <circle v-if="t > 0.75 && t < 1" cx="-17" cy="0" :r="4 + (t - 0.75) * 40" class="art-wave" :opacity="1 - (t - 0.75) * 4" />
                    <text x="8" y="4" text-anchor="middle">{{ live > 0.5 ? 'live' : 'wait' }}</text>
                </g>
            </template>

            <template v-else-if="index === 2">
                <rect x="10" y="10" width="200" height="142" rx="10" class="art-window" />
                <path d="M10 32H210" class="art-rule" />
                <circle v-for="dot in 3" :key="dot" :cx="14 + dot * 10" cy="21" r="3" class="art-wait" />
                <rect x="30" y="44" width="106" height="26" rx="6" class="art-input" />
                <text x="40" y="61">
                    {{ typed }}
                    <tspan v-if="t > 0.15 && t < 0.6" class="art-caret">|</tspan>
                </text>
                <rect x="144" y="44" width="52" height="26" rx="6" class="art-button" />
                <text x="170" y="61" text-anchor="middle" class="art-inverse">Apply</text>
                <g v-for="(line, row) in ['sign in', 'apply code', 'reload']" :key="line" :transform="`translate(30 ${88 + row * 22})`">
                    <rect width="13" height="13" rx="3" :class="t > 0.45 + row * 0.16 ? (red && row === 2 ? 'art-bad' : 'art-ok') : 'art-input'" />
                    <path v-if="t > 0.45 + row * 0.16" :d="red && row === 2 ? 'M4 4L9 9M9 4L4 9' : 'M3 7L5.500 9.500L10 4'" class="art-check" />
                    <text x="22" y="11">{{ line }}</text>
                </g>
                <circle v-if="click > 0 && click < 1" cx="158" cy="64" :r="4 + click * 18" class="art-wave" :opacity="1 - click" />
                <path :transform="cursor" d="M0 0V17L5 13L8 20L11.500 18.500L8.500 12H15Z" class="art-cursor" />
            </template>

            <template v-else>
                <g :transform="`translate(${(1 - slide) * 60} 0)`" :opacity="slide">
                    <rect x="16" y="14" width="188" height="132" rx="10" class="art-window" />
                    <circle cx="36" cy="34" r="9" class="art-avatar" />
                    <path d="M32 34.500L35 37.500L40.500 31" class="art-check" />
                    <text x="52" y="38">proofrun</text>
                    <path d="M16 52H204" class="art-rule" />
                    <rect
                        v-for="(width, row) in [150, 120, 136]"
                        :key="row"
                        x="30"
                        :y="64 + row * 17"
                        :width="width * span(t, 0.25 + row * 0.1, 0.5 + row * 0.1)"
                        height="7"
                        rx="3.500"
                        class="art-track"
                    />
                </g>
                <g :transform="`translate(100 126) scale(${label * (1 + Math.sin(label * Math.PI) * 0.25)})`">
                    <rect x="-70" y="-13" width="140" height="26" rx="13" :class="red ? 'art-pill-bad' : 'art-pill-ok'" />
                    <text x="0" y="4" text-anchor="middle" class="art-mono">proofrun: {{ red ? 'failed' : 'passed' }}</text>
                </g>
            </template>
        </svg>
        <span class="sr-only">{{ red ? 'Failed' : 'Done' }}</span>
    </li>
</template>
