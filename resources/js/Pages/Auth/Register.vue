<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import FormField from '@/Components/FormField.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });

function submit() {
    form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout title="Buat akun">
        <p class="-mt-2 mb-5 text-sm text-slate-600">Akun dipakai untuk membeli aplikasi dan menyimpan lisensi Anda.</p>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField id="name" label="Nama" :error="form.errors.name" required v-slot="{ describedby, invalid }">
                <input id="name" v-model="form.name" type="text" autocomplete="name" maxlength="100" required autofocus class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="email" label="Email" :error="form.errors.email" hint="Kami kirim tautan verifikasi ke email ini." required v-slot="{ describedby, invalid }">
                <input id="email" v-model="form.email" type="email" autocomplete="email" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password" label="Password" :error="form.errors.password" hint="Minimal 10 karakter, berisi huruf dan angka." required v-slot="{ describedby, invalid }">
                <input id="password" v-model="form.password" type="password" autocomplete="new-password" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
            </FormField>

            <FormField id="password_confirmation" label="Ulangi password" required v-slot="{ describedby }">
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="form-input" :aria-describedby="describedby" />
            </FormField>

            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Mendaftarkan…' : 'Daftar' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah punya akun?
            <Link href="/login" class="font-medium text-brand-700 hover:text-brand-900">Masuk</Link>
        </p>
    </AuthLayout>
</template>
