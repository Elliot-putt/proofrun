<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ password: '' });

const submit = () => form.post(route('password.confirm'), { onFinish: () => form.reset() });
</script>

<template>
    <GuestLayout>
        <Head title="Confirm Password" />

        <p class="text-ink-soft mb-4 text-sm">This is a secure area of the application. Please confirm your password before continuing.</p>

        <form class="grid gap-4" @submit.prevent="submit">
            <FormField label="Password" :error="form.errors.password">
                <input v-model="form.password" type="password" class="field" required autocomplete="current-password" autofocus />
            </FormField>

            <div class="flex justify-end">
                <button class="btn-primary" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">Confirm</button>
            </div>
        </form>
    </GuestLayout>
</template>
