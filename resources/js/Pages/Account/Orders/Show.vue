<script setup>
import { Link, router } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import LicenseCard from '@/Components/LicenseCard.vue';
import OrderStatusBadge from '@/Components/OrderStatusBadge.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';

defineProps({
    order: { type: Object, required: true },
    license: { type: Object, default: null },
    checkFailed: { type: Boolean, default: false },
});

function refresh() {
    router.reload({ only: ['order', 'license', 'checkFailed'] });
}
</script>

<template>
    <AccountLayout title="Detail pesanan">
        <div class="max-w-2xl space-y-5">
            <Alert v-if="order.status === 'paid'">Pembayaran diterima. Terima kasih! Kunci lisensi Anda ada di bawah dan juga tersimpan di halaman akun.</Alert>
            <Alert v-else-if="order.status === 'pending'" tone="warning">
                Pembayaran belum kami terima. Bila Anda baru saja membayar, konfirmasi dari Xendit biasanya masuk dalam beberapa detik sampai beberapa menit.
            </Alert>
            <Alert v-else-if="order.status === 'expired'" tone="warning">Batas waktu pembayaran sudah lewat. Silakan buat pesanan baru dari halaman produk.</Alert>
            <Alert v-else-if="order.status === 'failed'" tone="error">Pembayaran gagal disiapkan dan tidak ada dana yang ditarik. Silakan coba lagi dari halaman produk.</Alert>
            <Alert v-else-if="order.status === 'refunded'" tone="warning">Pesanan ini sudah di-refund{{ order.refundedAt ? ` pada ${order.refundedAt}` : '' }}. Lisensinya sudah dicabut.</Alert>
            <Alert v-if="checkFailed" tone="error">Status pembayaran belum bisa dicek saat ini. Coba muat ulang sebentar lagi.</Alert>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="order-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="order-title" class="text-lg font-semibold tracking-tight">{{ order.productName }}</h2>
                        <p class="mt-0.5 font-mono text-xs text-slate-500">{{ order.reference }}</p>
                    </div>
                    <OrderStatusBadge :status="order.status" :label="order.statusLabel" />
                </div>

                <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Total</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">{{ order.amount }}</dd>
                    </div>
                    <div v-if="order.productVersion">
                        <dt class="text-slate-500">Versi</dt>
                        <dd class="text-slate-900">{{ order.productVersion }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Dibuat</dt>
                        <dd class="text-slate-900">{{ order.createdAt }}</dd>
                    </div>
                    <div v-if="order.paidAt">
                        <dt class="text-slate-500">Dibayar</dt>
                        <dd class="text-slate-900">{{ order.paidAt }}</dd>
                    </div>
                    <div v-if="order.expiresAt">
                        <dt class="text-slate-500">Bayar sebelum</dt>
                        <dd class="text-slate-900">{{ order.expiresAt }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a v-if="order.paymentUrl" :href="order.paymentUrl" class="btn-primary">Lanjutkan pembayaran</a>
                    <button v-if="order.status === 'pending'" type="button" class="btn-secondary" @click="refresh">Cek status</button>
                    <Link v-if="order.productUrl" :href="order.productUrl" class="btn-secondary">Lihat produk</Link>
                </div>
            </section>

            <section v-if="license" aria-labelledby="license-title" class="space-y-3">
                <h2 id="license-title" class="text-lg font-semibold tracking-tight">Lisensi</h2>
                <LicenseCard :license="license" :show-order-link="false" />
            </section>

            <Link href="/akun" class="inline-block text-sm font-medium text-brand-700 hover:text-brand-900">Kembali ke ringkasan akun</Link>
        </div>
    </AccountLayout>
</template>
