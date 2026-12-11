<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineProps({
    email: { type: String, required: true },
    status: { type: String, default: null },
});

const form = useForm({});
</script>

<template>
    <AuthLayout title="Cek email Anda">
        <p class="text-sm text-slate-600">
            Kami sudah mengirim tautan verifikasi ke <strong class="font-semibold text-slate-900">{{ email }}</strong>.
            Buka tautan itu untuk mengaktifkan akun. Periksa juga folder spam.
        </p>

        <Alert v-if="status === 'verification-link-sent'" class="mt-4">Tautan verifikasi baru sudah dikirim.</Alert>

        <form class="mt-6" @submit.prevent="form.post('/email/verification-notification')">
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                {{ form.processing ? 'Mengirim…' : 'Kirim ulang tautan' }}
            </button>
        </form>

        <div class="mt-6 flex items-center justify-between gap-4 text-sm">
            <Link href="/akun/profil" class="font-medium text-brand-700 hover:text-brand-900">Salah email? Ubah</Link>
            <Link href="/logout" method="post" as="button" class="font-medium text-slate-600 hover:text-slate-900">Keluar</Link>
        </div>
    </AuthLayout>
</template>
