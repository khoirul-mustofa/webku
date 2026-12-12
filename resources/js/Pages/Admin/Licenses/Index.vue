<script setup>
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LicenseStatusBadge from '@/Components/LicenseStatusBadge.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    licenses: { type: Object, required: true },
    filters: { type: Object, required: true },
    statuses: { type: Array, required: true },
});

const search = reactive({ ...props.filters });

function release(activation) {
    if (confirm(`Lepas domain ${activation.domain}? Website di domain ini kehilangan lisensinya saat pengecekan berikutnya.`)) {
        router.post(activation.releaseUrl, {}, { preserveScroll: true });
    }
}

function applyFilters() {
    const query = Object.fromEntries(Object.entries(search).filter(([, value]) => value));
    router.get('/admin/licenses', query, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Lisensi">
        <form role="search" class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
            <label for="q" class="sr-only">Cari email, reference, atau kunci lengkap</label>
            <input id="q" v-model="search.q" type="search" placeholder="Email, reference, atau kunci lengkap…" class="form-input sm:max-w-sm" />
            <label for="status" class="sr-only">Status</label>
            <select id="status" v-model="search.status" class="form-input sm:max-w-52" @change="applyFilters">
                <option value="">Semua status</option>
                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
            </select>
            <button type="submit" class="btn-secondary">Cari</button>
        </form>

        <div v-if="licenses.data.length" class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Kunci</th>
                        <th scope="col" class="px-4 py-3 font-medium">Pelanggan</th>
                        <th scope="col" class="px-4 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 font-medium">Update hingga</th>
                        <th scope="col" class="px-4 py-3 font-medium">Aktivasi</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="license in licenses.data" :key="license.id">
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="block font-mono text-xs text-slate-700">{{ license.maskedKey }}</span>
                            <span class="block font-mono text-xs text-slate-500">{{ license.orderReference }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-medium text-slate-900">{{ license.customer }}</span>
                            <span class="block text-xs text-slate-500">{{ license.email }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            {{ license.product }}
                            <span v-if="license.edition" class="ml-1 rounded bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-700">{{ license.edition }}</span>
                            <span v-if="license.productVersion" class="block text-xs text-slate-500">Versi {{ license.productVersion }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            {{ license.updatesUntil }}
                            <span v-if="license.status === 'active' && !license.hasUpdates" class="block text-xs text-amber-700">Berakhir</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <span class="tabular-nums">{{ license.activations.length }} / {{ license.activationLimit ?? '∞' }}</span>
                            <ul v-if="license.activations.length" class="mt-1 space-y-1">
                                <li v-for="activation in license.activations" :key="activation.id" class="flex items-center gap-2 text-xs">
                                    <span class="break-all text-slate-700" :title="`Cek terakhir ${activation.lastCheckedAt}`">{{ activation.domain }}</span>
                                    <button type="button" class="shrink-0 font-medium text-red-700 hover:text-red-900" @click="release(activation)">Lepas</button>
                                </li>
                            </ul>
                        </td>
                        <td class="px-4 py-3">
                            <LicenseStatusBadge :status="license.status" :label="license.statusLabel" />
                            <span class="mt-1 block whitespace-nowrap text-xs text-slate-500">Terbit {{ license.issuedAt }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState
            v-else
            class="mt-6 bg-white"
            :title="filters.q || filters.status ? 'Tidak ada lisensi yang cocok' : 'Belum ada lisensi'"
            :message="filters.q || filters.status ? 'Coba ubah kata kunci atau filter status. Kunci harus diketik lengkap.' : 'Lisensi terbit otomatis setelah pesanan lunas.'"
        />

        <AdminPagination class="mt-6" :paginator="licenses" />
    </AdminLayout>
</template>
