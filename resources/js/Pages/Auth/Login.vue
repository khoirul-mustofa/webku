<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps({ status: { type: String, default: null } });

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post('/login', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <AuthLayout title="Masuk">
        <Alert v-if="status" class="mb-4">{{ status }}</Alert>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField id="email" label="Email" :error="form.errors.email" required v-slot="{ describedby, invalid }">
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    required
                    autofocus
                    class="form-input"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                />
            </FormField>

            <FormField id="password" label="Password" :error="form.errors.password" required v-slot="{ describedby, invalid }">
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="form-input"
                    :aria-invalid="invalid"
                    :aria-describedby="describedby"
                />
            </FormField>

            <div class="flex items-center justify-between gap-4 text-sm">
                <label class="flex items-center gap-2 text-slate-700">
                    <input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 text-brand-600" />
                    Ingat saya
                </label>
                <Link href="/forgot-password" class="font-medium text-brand-700 hover:text-brand-900">Lupa password?</Link>
            </div>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Memproses…' : 'Masuk' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun?
            <Link href="/register" class="font-medium text-brand-700 hover:text-brand-900">Daftar</Link>
        </p>
    </AuthLayout>
</template>
