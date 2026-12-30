<script setup lang="ts">
import FormField from '@/Components/FormField.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps<{ mustVerifyEmail?: boolean; status?: string }>();

const user = usePage().props.auth.user;

const form = useForm({
    name: user?.name ?? '',
    email: user?.email ?? '',
});
</script>

<template>
    <section class="card">
        <h2 class="card-title">Profile information</h2>
        <p class="hint">Update your name and email address.</p>

        <form class="mt-4 grid gap-4 md:grid-cols-2" @submit.prevent="form.patch(route('profile.update'))">
            <FormField label="Name" :error="form.errors.name">
                <input v-model="form.name" type="text" class="field" required autocomplete="name" />
            </FormField>

            <FormField label="Email" :error="form.errors.email">
                <input v-model="form.email" type="email" class="field" required autocomplete="username" />
            </FormField>

            <div v-if="mustVerifyEmail && user?.email_verified_at === null" class="text-sm md:col-span-2">
                <p class="text-gray-700">
                    Your email address is unverified.
                    <Link :href="route('verification.send')" method="post" as="button" class="text-ink font-medium underline">
                        Send the verification email again.
                    </Link>
                </p>
                <p v-if="status === 'verification-link-sent'" class="text-pass mt-2 font-medium">
                    A new verification link has been sent to your email address.
                </p>
            </div>

            <div class="flex items-center gap-4 md:col-span-2">
                <button class="btn-primary" :disabled="form.processing">Save</button>
                <p v-if="form.recentlySuccessful" class="text-ink-soft text-sm" role="status">Saved.</p>
            </div>
        </form>
    </section>
</template>
