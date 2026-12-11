<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps({ status: { type: String, default: null } });

const form = useForm({ email: '' });
</script>

<template>
    <AuthLayout title="Lupa password">
        <p class="mb-4 text-sm text-slate-600">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.</p>

        <Alert v-if="status" class="mb-4">{{ status }}</Alert>

        <form class="space-y-4" novalidate @submit.prevent="form.post('/forgot-password')">
            <FormField id="email" label="Email" :error="form.errors.email" required v-slot="{ describedby, invalid }">
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    class="form-input"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                />
            </FormField>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Mengirim…' : 'Kirim tautan' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm">
            <Link href="/login" class="font-medium text-brand-700 hover:text-brand-900">Kembali ke halaman masuk</Link>
        </p>
    </AuthLayout>
</template>
