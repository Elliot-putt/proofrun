<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import Notice from '@/Components/Notice.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string }>();

const form = useForm({ email: '' });
</script>

<template>
    <GuestLayout>
        <Head title="Forgot Password" />

        <div class="mb-6 text-center">
            <h1 class="text-ink mt-2 text-xl font-semibold">Password Recovery</h1>
        </div>

        <p class="text-ink-soft mb-6 text-sm">Forgot your password? No problem. Enter your email address and we'll send you a password reset link.</p>

        <Notice v-if="status" tone="success" class="mb-4 font-medium">{{ status }}</Notice>

        <form class="grid gap-4" @submit.prevent="form.post(route('password.email'))">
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

            <button class="btn-primary mt-2 w-full" :class="{ 'opacity-70': form.processing }" :disabled="form.processing">
                {{ form.processing ? 'Sending...' : 'Send Password Reset Link' }}
            </button>

            <div class="text-center">
                <Link :href="route('login')" class="text-ink-soft hover:text-ink text-sm transition-colors">Return to login</Link>
            </div>
        </form>
    </GuestLayout>
</template>
