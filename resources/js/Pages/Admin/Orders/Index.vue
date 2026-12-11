<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import OrderStatusBadge from '@/Components/OrderStatusBadge.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, required: true },
    statuses: { type: Array, required: true },
});

const search = reactive({ ...props.filters });

function applyFilters() {
    const query = Object.fromEntries(Object.entries(search).filter(([, value]) => value));
    router.get('/admin/orders', query, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Pesanan">
        <form role="search" class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
            <label for="q" class="sr-only">Cari reference atau email</label>
            <input id="q" v-model="search.q" type="search" placeholder="Cari reference atau email…" class="form-input sm:max-w-xs" />
            <label for="status" class="sr-only">Status</label>
            <select id="status" v-model="search.status" class="form-input sm:max-w-52" @change="applyFilters">
                <option value="">Semua status</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
            <button type="submit" class="btn-secondary">Cari</button>
        </form>

        <div v-if="orders.data.length" class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Reference</th>
                        <th scope="col" class="px-4 py-3 font-medium">Pelanggan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Dibuat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="order in orders.data" :key="order.reference">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                            <Link :href="order.url" class="text-brand-700 hover:text-brand-900 hover:underline">{{ order.reference }}</Link>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-medium text-slate-900">{{ order.customer }}</span>
                            <span class="block text-xs text-slate-500">{{ order.email }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ order.product }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ order.amount }}</td>
                        <td class="px-4 py-3"><OrderStatusBadge :status="order.status" :label="order.statusLabel" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ order.createdAt }}
                            <span v-if="order.paidAt" class="block text-xs text-emerald-700">Lunas {{ order.paidAt }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState
            v-else
            class="mt-6 bg-white"
            :title="filters.q || filters.status ? 'Tidak ada pesanan yang cocok' : 'Belum ada pesanan'"
            :message="filters.q || filters.status ? 'Coba ubah kata kunci atau filter status.' : 'Pesanan pelanggan akan muncul di sini setelah checkout pertama.'"
        />

        <AdminPagination class="mt-6" :paginator="orders" />
    </AdminLayout>
</template>
