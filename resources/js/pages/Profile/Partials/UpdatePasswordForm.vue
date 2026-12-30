<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import { useForm, usePage } from '@inertiajs/vue3';

const hasPassword = usePage().props.auth.user?.has_password ?? true;

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () =>
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
            }

            if (form.errors.current_password) {
                form.reset('current_password');
            }
        },
    });
</script>

<template>
    <section class="card">
        <h2 class="card-title">{{ hasPassword ? 'Update password' : 'Set a password' }}</h2>
        <p class="hint">Use a long, random password to keep your account secure.</p>

        <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="updatePassword">
            <FormField v-if="hasPassword" label="Current password" :error="form.errors.current_password" class="md:col-span-2">
                <input v-model="form.current_password" type="password" class="field" autocomplete="current-password" />
            </FormField>

            <FormField label="New password" :error="form.errors.password">
                <input v-model="form.password" type="password" class="field" autocomplete="new-password" />
            </FormField>

            <FormField label="Confirm password" :error="form.errors.password_confirmation">
                <input v-model="form.password_confirmation" type="password" class="field" autocomplete="new-password" />
            </FormField>

            <div class="flex items-center gap-4 md:col-span-2">
                <button class="btn-primary" :disabled="form.processing">Save</button>
                <p v-if="form.recentlySuccessful" class="text-ink-soft text-sm" role="status">Saved.</p>
            </div>
        </form>
    </section>
</template>
