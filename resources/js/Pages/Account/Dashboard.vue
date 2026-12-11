<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';

const page = usePage();
</script>

<template>
    <AccountLayout :title="`Halo, ${page.props.auth.user.name}`">
        <div class="space-y-8">
            <section aria-labelledby="lisensi-title">
                <h2 id="lisensi-title" class="text-lg font-semibold tracking-tight">Lisensi saya</h2>
                <div class="mt-3">
                    <EmptyState title="Belum ada lisensi" message="Lisensi aplikasi yang Anda beli akan muncul di sini, lengkap dengan kunci dan masa update.">
                        <Link href="/produk" class="btn-primary mt-5 inline-flex">Lihat produk</Link>
                    </EmptyState>
                </div>
            </section>

            <section aria-labelledby="pesanan-title">
                <h2 id="pesanan-title" class="text-lg font-semibold tracking-tight">Riwayat pesanan</h2>
                <div class="mt-3">
                    <EmptyState title="Belum ada pesanan" message="Pesanan dan status pembayaran Anda akan tercatat di sini." />
                </div>
            </section>
        </div>
    </AccountLayout>
</template>
