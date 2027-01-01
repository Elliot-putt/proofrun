<script setup lang="ts">
import Footer from '@/Components/Landing/Footer.vue';
import Nav from '@/Components/Landing/Nav.vue';
import { Head, Link } from '@inertiajs/vue3';
import '../../css/landing.css';

defineProps<{ canLogin?: boolean; canRegister?: boolean }>();

const steps = [
    { title: 'Connect GitHub', body: 'Create the GitHub App, then pick a repository and the branch that deploys.' },
    { title: 'Describe your app', body: 'Give it your login page, named test accounts, any instructions and an AI model.' },
    { title: 'Merge as usual', body: 'When a pull request merges, a test run is queued and waits. Nothing is tested yet.' },
    {
        title: 'Report the deploy',
        body: 'Your pipeline calls the deploy endpoint with the commit it shipped, or GitHub reports a deployment status.',
    },
    {
        title: 'The AI reads the change',
        body: 'It gets the pull request title, description and diff, and works out what a user should now be able to do.',
    },
    { title: 'A real browser checks it', body: 'Playwright drives Chromium through your site. The browser can only reach the hosts you allow.' },
    {
        title: 'You get the evidence',
        body: 'The verdict, steps and screenshots are saved and posted as a comment on the pull request. Failed runs can go to Slack.',
    },
];

const verdicts = [
    { title: 'Passed', body: 'The change works.' },
    { title: 'Failed', body: 'The change broke something.' },
    { title: 'Skipped', body: 'Nothing a browser could check, such as a documentation change.' },
    { title: 'Could not test', body: 'The tester could not get far enough, for example it could not sign in.' },
    { title: 'Errored', body: 'The runner or the model failed before giving a verdict.' },
];
</script>

<template>
    <Head title="How AI testing after deployment works" />

    <div class="lp bg-paper text-ink min-h-screen">
        <a href="#main" class="skip-link">Skip to content</a>
        <Nav :can-login="canLogin" :can-register="canRegister" />
        <main id="main" tabindex="-1" class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
            <h1 class="text-4xl font-bold sm:text-6xl">How AI testing <span class="highlight">after deployment</span> works</h1>
            <p class="text-ink-soft mt-6 text-lg">
                Proofrun is release verification for merged pull requests. It tests the change where your users will meet it, after it is live, and
                you write no test scripts.
            </p>

            <h2 class="mt-16 text-3xl font-bold">From merge to verdict</h2>
            <ol class="mt-6 space-y-3">
                <li v-for="(step, index) in steps" :key="step.title" class="card !p-4">
                    <h3 class="font-display text-lg font-bold">
                        <span class="text-brand mr-2 font-mono text-sm">{{ index + 1 }}</span>{{ step.title }}
                    </h3>
                    <p class="text-ink-soft mt-1">{{ step.body }}</p>
                </li>
            </ol>

            <h2 class="mt-16 text-3xl font-bold">What a test run can tell you</h2>
            <dl class="mt-6 space-y-3">
                <div v-for="verdict in verdicts" :key="verdict.title" class="border-ink border-t-2 pt-3">
                    <dt class="font-display font-bold">{{ verdict.title }}</dt>
                    <dd class="text-ink-soft">{{ verdict.body }}</dd>
                </div>
            </dl>

            <div v-if="canRegister" class="mt-16">
                <Link :href="route('register')" class="btn-primary lp-btn">Get started</Link>
            </div>
        </main>
        <Footer :can-login="canLogin" />
    </div>
</template>
