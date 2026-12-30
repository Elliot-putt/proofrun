<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import GitHubButton from '@/Components/GitHubButton.vue';
import Notice from '@/Components/Notice.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{ canResetPassword?: boolean; status?: string }>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <div class="mb-8 text-center">
            <h1 class="page-title mt-2">Welcome Back</h1>
            <p class="text-ink-soft text-sm">Sign in to your account to continue</p>
        </div>

        <Notice v-if="status" tone="success" class="mb-4 font-medium">{{ status }}</Notice>

        <div v-if="$page.props.githubLogin" class="mb-6">
            <GitHubButton label="Sign in with GitHub" />
            <p class="mt-4 text-center text-xs text-gray-500">or use your email</p>
        </div>

        <Notice v-if="$page.props.flash.status" tone="warning" class="mb-4">{{ $page.props.flash.status }}</Notice>

        <form class="grid gap-4" @submit.prevent="submit">
            <FormField label="Email" :error="form.errors.email">
                <input
                    v-model="form.email"
                    type="email"
                    class="field"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Enter your email address"
                />
            </FormField>

            <FormField label="Password" :error="form.errors.password">
                <input
                    v-model="form.password"
                    type="password"
                    class="field"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                />
            </FormField>

            <label class="flex items-center">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    name="remember"
                    class="border-edge text-brand focus:border-brand focus:ring-brand rounded-sm"
                />
                <span class="text-ink-soft ms-2 text-sm">Remember me</span>
            </label>

            <button class="btn-primary mt-2 w-full" :class="{ 'opacity-70': form.processing }" :disabled="form.processing">
                {{ form.processing ? 'Logging in...' : 'Log in' }}
            </button>

            <div class="flex items-center justify-between">
                <Link v-if="canResetPassword" :href="route('password.request')" class="text-ink-soft hover:text-ink text-sm transition-colors">
                    Forgot your password?
                </Link>

                <Link :href="route('register')" class="text-ink-soft hover:text-ink text-sm transition-colors">Don't have an account?</Link>
            </div>
        </form>
    </GuestLayout>
</template>
