<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import GitHubButton from '@/Components/GitHubButton.vue';
import Notice from '@/Components/Notice.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <GuestLayout>
        <Head title="Register" />

        <div class="mb-8 text-center">
            <h1 class="page-title mt-2">Create Account</h1>
            <p class="text-ink-soft text-sm">Sign up to get started</p>
        </div>

        <div v-if="$page.props.githubLogin" class="mb-6">
            <GitHubButton label="Sign up with GitHub" />
            <p class="mt-4 text-center text-xs text-gray-500">or use your email</p>
        </div>

        <Notice v-if="$page.props.flash.status" tone="warning" class="mb-4">{{ $page.props.flash.status }}</Notice>

        <form class="grid gap-4" @submit.prevent="submit">
            <FormField label="Name" :error="form.errors.name">
                <input v-model="form.name" type="text" class="field" required autofocus autocomplete="name" placeholder="Enter your full name" />
            </FormField>

            <FormField label="Email" :error="form.errors.email">
                <input v-model="form.email" type="email" class="field" required autocomplete="username" placeholder="Enter your email address" />
            </FormField>

            <FormField label="Password" :error="form.errors.password">
                <input v-model="form.password" type="password" class="field" required autocomplete="new-password" placeholder="Create a password" />
            </FormField>

            <FormField label="Confirm Password" :error="form.errors.password_confirmation">
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    class="field"
                    required
                    autocomplete="new-password"
                    placeholder="Confirm your password"
                />
            </FormField>

            <button class="btn-primary mt-2 w-full" :class="{ 'opacity-70': form.processing }" :disabled="form.processing">
                {{ form.processing ? 'Creating account...' : 'Register' }}
            </button>

            <div class="text-center">
                <Link :href="route('login')" class="text-ink-soft hover:text-ink text-sm transition-colors">Already have an account? Sign in</Link>
            </div>
        </form>
    </GuestLayout>
</template>
