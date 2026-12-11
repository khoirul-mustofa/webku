<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LicenseCard from '@/Components/LicenseCard.vue';
import OrderStatusBadge from '@/Components/OrderStatusBadge.vue';

defineProps({
    licenses: { type: Array, required: true },
    orders: { type: Array, required: true },
});

const page = usePage();
</script>

<template>
    <AccountLayout :title="`Halo, ${page.props.auth.user.name}`">
        <div class="space-y-8">
            <section aria-labelledby="lisensi-title">
                <h2 id="lisensi-title" class="text-lg font-semibold tracking-tight">Lisensi saya</h2>
                <div v-if="licenses.length" class="mt-3 grid gap-4 lg:grid-cols-2">
                    <LicenseCard v-for="license in licenses" :key="license.id" :license="license" />
                </div>
                <div v-else class="mt-3">
                    <EmptyState title="Belum ada lisensi" message="Lisensi aplikasi yang Anda beli akan muncul di sini, lengkap dengan kunci dan masa update.">
                        <Link href="/produk" class="btn-primary mt-5 inline-flex">Lihat produk</Link>
                    </EmptyState>
                </div>
            </section>

            <section aria-labelledby="pesanan-title">
                <h2 id="pesanan-title" class="text-lg font-semibold tracking-tight">Riwayat pesanan</h2>
                <ul v-if="orders.length" class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                    <li v-for="order in orders" :key="order.reference">
                        <Link :href="order.url" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 hover:bg-slate-50 sm:px-5">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-900">{{ order.productName }}</span>
                                <span class="block text-xs text-slate-500">{{ order.createdAt }} · <span class="font-mono">{{ order.reference }}</span></span>
                            </span>
                            <span class="flex items-center gap-3">
                                <span class="text-sm font-semibold tabular-nums text-slate-900">{{ order.amount }}</span>
                                <OrderStatusBadge :status="order.status" :label="order.statusLabel" />
                            </span>
                        </Link>
                    </li>
                </ul>
                <div v-else class="mt-3">
                    <EmptyState title="Belum ada pesanan" message="Pesanan dan status pembayaran Anda akan tercatat di sini." />
                </div>
            </section>
        </div>
    </AccountLayout>
</template>
