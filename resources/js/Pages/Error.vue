<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({ status: { type: Number, required: true } });

const messages = {
    403: ['Akses ditolak', 'Anda tidak memiliki izin untuk membuka halaman ini.'],
    404: ['Halaman tidak ditemukan', 'Halaman yang Anda cari mungkin sudah dipindahkan atau tidak pernah ada.'],
    500: ['Terjadi kesalahan', 'Ada masalah di server kami. Silakan coba beberapa saat lagi.'],
    503: ['Sedang dalam pemeliharaan', 'Kami akan segera kembali.'],
};

const message = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-xl px-4 py-24 text-center sm:px-6">
            <p class="text-sm font-semibold text-brand-700">{{ status }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ message[0] }}</h1>
            <p class="mt-3 text-slate-600">{{ message[1] }}</p>
            <div class="mt-8 flex justify-center gap-3">
                <Link href="/" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white hover:bg-brand-700">Ke beranda</Link>
                <Link href="/artikel" class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold hover:bg-slate-50">Baca artikel</Link>
            </div>
        </div>
    </PublicLayout>
</template>
