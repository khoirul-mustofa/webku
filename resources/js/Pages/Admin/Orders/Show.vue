<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Alert from '@/Components/Alert.vue';
import FormField from '@/Components/FormField.vue';
import LicenseStatusBadge from '@/Components/LicenseStatusBadge.vue';
import OrderStatusBadge from '@/Components/OrderStatusBadge.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    order: { type: Object, required: true },
    license: { type: Object, default: null },
    refundUrl: { type: String, default: null },
    refundWindowDays: { type: Number, required: true },
});

const form = useForm({ reason: '' });

function refund() {
    const message = `Tandai pesanan ${props.order.reference} sebagai dikembalikan? Lisensinya akan dicabut dan pembeli dikabari lewat email. Tindakan ini tidak bisa dibatalkan.`;
    if (window.confirm(message)) {
        form.post(props.refundUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <AdminLayout title="Detail pesanan">
        <div class="max-w-3xl space-y-6">
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="order-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="order-title" class="text-lg font-semibold tracking-tight text-slate-900">
                            {{ order.productName }}
                            <span v-if="order.productVersion" class="font-normal text-slate-500">{{ order.productVersion }}</span>
                        </h2>
                        <p class="mt-0.5 break-all font-mono text-xs text-slate-500">{{ order.reference }}</p>
                    </div>
                    <OrderStatusBadge :status="order.status" :label="order.statusLabel" />
                </div>

                <Alert v-if="order.licenseChangeNotApplied" tone="warning" class="mt-4">
                    {{ order.typeLabel }} ini sudah dibayar tetapi tidak diterapkan ke lisensi, karena lisensinya sudah berubah (mis. sudah Pro atau dicabut) saat pembayaran masuk. Hubungi pembeli dan pertimbangkan refund.
                </Alert>

                <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Jenis</dt>
                        <dd class="text-slate-900">{{ order.typeLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Pelanggan</dt>
                        <dd class="text-slate-900">{{ order.customer }}</dd>
                        <dd class="break-all text-xs text-slate-500">{{ order.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Total</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">{{ order.amount }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Dibuat</dt>
                        <dd class="text-slate-900">{{ order.createdAt }}</dd>
                    </div>
                    <div v-if="order.paidAt">
                        <dt class="text-slate-500">Dibayar</dt>
                        <dd class="text-slate-900">{{ order.paidAt }}</dd>
                    </div>
                    <div v-if="order.paymentId">
                        <dt class="text-slate-500">ID pembayaran Xendit</dt>
                        <dd class="break-all font-mono text-xs text-slate-900">{{ order.paymentId }}</dd>
                    </div>
                    <div v-if="order.paymentSessionId">
                        <dt class="text-slate-500">ID sesi Xendit</dt>
                        <dd class="break-all font-mono text-xs text-slate-900">{{ order.paymentSessionId }}</dd>
                    </div>
                    <div v-if="order.refundedAt">
                        <dt class="text-slate-500">Dikembalikan</dt>
                        <dd class="text-slate-900">{{ order.refundedAt }}</dd>
                    </div>
                    <div v-if="order.refundReason" class="sm:col-span-2">
                        <dt class="text-slate-500">Alasan refund</dt>
                        <dd class="whitespace-pre-line text-slate-900">{{ order.refundReason }}</dd>
                    </div>
                </dl>
            </section>

            <section v-if="license" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="license-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="license-title" class="text-base font-semibold text-slate-900">Lisensi<template v-if="license.edition"> · {{ license.edition }}</template></h2>
                    <LicenseStatusBadge :status="license.status" :label="license.statusLabel" />
                </div>
                <p class="mt-3 font-mono text-sm text-slate-700">{{ license.maskedKey }}</p>
                <p class="mt-1 text-sm text-slate-500">
                    Update sampai {{ license.updatesUntil }}<template v-if="license.revokedAt"> · dicabut {{ license.revokedAt }}</template>
                </p>
            </section>

            <section v-if="refundUrl" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="refund-title">
                <h2 id="refund-title" class="text-base font-semibold text-slate-900">Refund</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Kembalikan dana dulu lewat dashboard Xendit (cari ID pembayaran di atas), lalu catat di sini. Sistem akan {{ { upgrade: 'mengembalikan lisensi ke Lite', renewal: 'mengembalikan masa update lisensi', purchase: 'mencabut lisensi' }[order.type] }}, mencatat audit log, dan mengirim email ke pembeli.
                </p>
                <Alert v-if="order.refundWindowPassed" tone="warning" class="mt-4">
                    Batas pengajuan refund {{ refundWindowDays }} hari sudah lewat ({{ order.refundDeadline }}). Lanjutkan hanya bila pembeli mengajukan sebelum batas itu.
                </Alert>
                <p v-else class="mt-2 text-sm text-slate-600">Batas pengajuan refund: <span class="font-medium text-slate-900">{{ order.refundDeadline }}</span></p>

                <form class="mt-4 space-y-4" novalidate @submit.prevent="refund">
                    <FormField id="reason" label="Alasan refund" :error="form.errors.reason" hint="Contoh: permintaan pembeli lewat email tanggal ..., dana dikembalikan di Xendit." required v-slot="{ describedby, invalid }">
                        <textarea id="reason" v-model="form.reason" rows="3" maxlength="500" required class="form-input" :aria-invalid="invalid" :aria-describedby="describedby" />
                    </FormField>
                    <button type="submit" class="btn-danger" :disabled="form.processing">{{ form.processing ? 'Memproses…' : 'Catat refund' }}</button>
                </form>
            </section>

            <Link href="/admin/orders" class="inline-block text-sm font-medium text-brand-700 hover:text-brand-900">Kembali ke daftar pesanan</Link>
        </div>
    </AdminLayout>
</template>
