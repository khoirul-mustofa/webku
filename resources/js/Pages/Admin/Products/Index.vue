<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = reactive({ ...props.filters });

function applyFilters() {
    const query = Object.fromEntries(Object.entries(search).filter(([, value]) => value));
    router.get('/admin/products', query, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Produk">
        <template #actions>
            <Link href="/admin/products/create" class="btn-primary">Tambah produk</Link>
        </template>

        <form role="search" class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
            <label for="q" class="sr-only">Cari nama produk</label>
            <input id="q" v-model="search.q" type="search" placeholder="Cari nama produk…" class="form-input sm:max-w-xs" />
            <label for="status" class="sr-only">Status</label>
            <select id="status" v-model="search.status" class="form-input sm:max-w-44" @change="applyFilters">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="draft">Draft</option>
            </select>
            <button type="submit" class="btn-secondary">Cari</button>
        </form>

        <div v-if="products.data.length" class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Harga</th>
                        <th scope="col" class="px-4 py-3 font-medium">Versi</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="product in products.data" :key="product.id">
                        <td class="px-4 py-3">
                            <Link :href="product.editUrl" class="font-medium text-slate-900 hover:text-brand-700">{{ product.name }}</Link>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ product.price }}<span v-if="product.onSale" class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Promo</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ product.version ?? '-' }}</td>
                        <td class="px-4 py-3"><StatusBadge :status="product.status" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a v-if="product.publicUrl" :href="product.publicUrl" target="_blank" rel="noopener" class="mr-3 text-slate-500 hover:text-slate-900">Lihat</a>
                            <Link :href="product.releasesUrl" class="mr-3 text-slate-500 hover:text-slate-900">Rilis</Link>
                            <Link :href="product.editUrl" class="font-medium text-brand-700 hover:text-brand-900">Ubah</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState
            v-else
            class="mt-6 bg-white"
            :title="filters.q || filters.status ? 'Tidak ada produk yang cocok' : 'Belum ada produk'"
            :message="filters.q || filters.status ? 'Coba ubah kata kunci atau filter status.' : 'Tambahkan aplikasi atau produk digital pertama.'"
        />

        <AdminPagination class="mt-6" :paginator="products" />
    </AdminLayout>
</template>
