<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{ email: string; token: string }>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => form.post(route('password.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <GuestLayout>
        <Head title="Reset Password" />

        <div class="mb-8 text-center">
            <span class="text-ink text-xl font-bold">{{ $page.props.appName }}</span>
            <h1 class="page-title mt-2">Reset Your Password</h1>
            <p class="text-ink-soft text-sm">Create a new secure password for your account</p>
        </div>

        <form class="grid gap-4" @submit.prevent="submit">
            <FormField label="Email" :error="form.errors.email">
                <input v-model="form.email" type="email" class="field" required autofocus autocomplete="username" readonly />
                <span class="mt-1 block text-xs font-normal text-gray-500">This email address cannot be changed</span>
            </FormField>

            <FormField label="New Password" :error="form.errors.password">
                <input v-model="form.password" type="password" class="field" required autocomplete="new-password" />
            </FormField>

            <FormField label="Confirm New Password" :error="form.errors.password_confirmation">
                <input v-model="form.password_confirmation" type="password" class="field" required autocomplete="new-password" />
            </FormField>

            <button class="btn-primary mt-2 w-full" :class="{ 'opacity-70': form.processing }" :disabled="form.processing">
                {{ form.processing ? 'Resetting...' : 'Reset Password' }}
            </button>

            <div class="text-center">
                <Link :href="route('login')" class="text-ink-soft hover:text-ink text-sm transition-colors">Return to login</Link>
            </div>
        </form>
    </GuestLayout>
</template>
