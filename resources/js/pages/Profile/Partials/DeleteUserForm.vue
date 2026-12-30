<script setup lang="ts">
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const hasPassword = usePage().props.auth.user?.has_password ?? true;
const confirming = ref(false);
const passwordInput = ref<HTMLInputElement | null>(null);

const form = useForm({ password: '' });

const confirm = async () => {
    confirming.value = true;
    await nextTick();
    passwordInput.value?.focus();
};

const close = () => {
    confirming.value = false;
    form.clearErrors();
    form.reset();
};

const deleteUser = () =>
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: close,
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
</script>

<template>
    <section class="card">
        <h2 class="card-title">Delete account</h2>
        <p class="hint">Deleting your account permanently deletes its projects, runs and connections.</p>
        <button type="button" class="btn-danger mt-4" @click="confirm">Delete account</button>

        <Modal :show="confirming" labelledby="delete-account-title" @close="close">
            <form class="p-6" @submit.prevent="deleteUser">
                <h2 id="delete-account-title" class="card-title">Are you sure you want to delete your account?</h2>
                <p class="hint">
                    Everything in it is permanently deleted.
                    <template v-if="hasPassword">Enter your password to confirm.</template>
                </p>

                <div v-if="hasPassword" class="mt-6">
                    <label for="delete-account-password" class="sr-only">Password</label>
                    <input
                        id="delete-account-password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="field w-3/4"
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="btn-secondary" @click="close">Cancel</button>
                    <button class="btn-danger" :disabled="form.processing">Delete account</button>
                </div>
            </form>
        </Modal>
    </section>
</template>
