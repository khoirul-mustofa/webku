<script setup>
import { useForm } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const form = useForm({ password: '' });

function submit() {
    form.post('/user/confirm-password', { onFinish: () => form.reset() });
}
</script>

<template>
    <AuthLayout title="Konfirmasi password">
        <p class="mb-4 text-sm text-slate-600">Demi keamanan, masukkan kembali password Anda untuk melanjutkan.</p>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField id="password" label="Password" :error="form.errors.password" required v-slot="{ describedby, invalid }">
                <input id="password" v-model="form.password" type="password" autocomplete="current-password" required autofocus class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">Konfirmasi</button>
        </form>
    </AuthLayout>
</template>
