<script setup lang="ts">
import CopyButton from '@/Components/CopyButton.vue';
import Note from '@/Components/Landing/Note.vue';
import PinScene from '@/Components/Landing/PinScene.vue';
import { span } from '@/composables/landing/pinned';
import { runLocally } from '@/landing/links';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ canRegister?: boolean }>();

const ticked = ref(false);

const setup = [
    { title: 'Connect', body: 'Create the GitHub App and pick a repository and the branch that deploys.' },
    { title: 'Describe', body: 'Give it your login page, named test accounts and a key for your AI provider.' },
    { title: 'Signal', body: 'Have your pipeline call the deploy endpoint when the change is live.' },
];

const rise = (progress: number, order: number) => {
    const shown = span(progress, order * 0.18, order * 0.18 + 0.4);

    return shown === 1 ? {} : { opacity: shown, transform: `translateY(${(1 - shown) * 40}px)` };
};

const curl = `curl --fail-with-body -X POST https://your-proofrun.example/api/deployments \\
  -H "Authorization: Bearer $PROOFRUN_TOKEN" \\
  -H "Content-Type: application/json" \\
  -d '{"commit": "'"$GIT_SHA"'"}'`;
</script>

<template>
    <PinScene v-slot="{ progress, pinned }" :hold="50" :settle="1" tone="bg-brand-tint" last>
        <section class="landing-section bg-brand-tint py-20" aria-labelledby="closing-title">
            <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-2">
                <div class="min-w-0" :style="pinned ? rise(progress, 0) : {}">
                    <h2 id="closing-title" class="text-4xl font-bold sm:text-5xl">Ship it. Then prove it.</h2>
                    <ol class="mt-6 space-y-3">
                        <li v-for="(step, index) in setup" :key="step.title" class="card !p-4">
                            <h3 class="font-display text-lg font-bold">
                                <span class="text-brand mr-2 font-mono text-sm">{{ index + 1 }}</span>{{ step.title }}
                            </h3>
                            <p class="text-ink-soft mt-1 text-sm">{{ step.body }}</p>
                        </li>
                    </ol>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <Link v-if="canRegister" href="/register" class="btn-primary lp-btn">Get started</Link>
                        <a :href="runLocally" class="btn-secondary lp-btn">Run it on your laptop</a>
                    </div>
                    <p class="text-ink-soft mt-3 text-sm">
                        Cloudflare Containers need the Workers Paid plan. Claude needs an API key, as a Pro or Max subscription can't be used.
                    </p>
                </div>
                <div class="min-w-0" :style="pinned ? rise(progress, 1) : {}">
                    <div class="bg-ink rounded-xl p-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-card text-sm font-medium">Tell Proofrun about a deploy</p>
                            <CopyButton :text="curl" />
                        </div>
                        <pre tabindex="0" class="text-card mt-3 overflow-x-auto font-mono text-xs leading-6"><code>{{ curl }}</code></pre>
                    </div>
                    <div class="mt-8 flex flex-col items-center text-center">
                        <Note text="go on, tick it" class="mb-2 -translate-x-24" />
                        <label class="big-check" :class="{ 'is-ticked': ticked }">
                            <input v-model="ticked" type="checkbox" class="sr-only" />
                            <span class="big-check-box" aria-hidden="true">
                                <svg viewBox="0 0 40 40"><path d="M8 21L17 30L32 11" pathLength="1" /></svg>
                            </span>
                            <template v-if="ticked">
                                <i v-for="spark in 10" :key="spark" class="spark" aria-hidden="true" :style="{ '--angle': `${spark * 36}deg` }"></i>
                            </template>
                            <span class="sr-only">Tick to celebrate a passed run</span>
                        </label>
                        <p class="font-display mt-5 h-8 text-2xl font-bold" aria-live="polite">{{ ticked ? 'Now do it to your PR' : '' }}</p>
                    </div>
                </div>
            </div>
        </section>
    </PinScene>
</template>
