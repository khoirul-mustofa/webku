<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    articles: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const search = reactive({ ...props.filters });

function applyFilters() {
    const query = Object.fromEntries(Object.entries(search).filter(([, value]) => value));
    router.get('/admin/articles', query, { preserveState: true, replace: true });
}
</script>

<template>
    <AdminLayout title="Artikel">
        <template #actions>
            <Link href="/admin/articles/create" class="btn-primary">Tulis artikel</Link>
        </template>

        <form role="search" class="flex flex-col gap-3 sm:flex-row" @submit.prevent="applyFilters">
            <label for="q" class="sr-only">Cari judul</label>
            <input id="q" v-model="search.q" type="search" placeholder="Cari judul…" class="form-input sm:max-w-xs" />
            <label for="status" class="sr-only">Status</label>
            <select id="status" v-model="search.status" class="form-input sm:max-w-44" @change="applyFilters">
                <option value="">Semua status</option>
                <option value="published">Terbit</option>
                <option value="scheduled">Terjadwal</option>
                <option value="draft">Draft</option>
            </select>
            <label for="source" class="sr-only">Asal</label>
            <select id="source" v-model="search.source" class="form-input sm:max-w-44" @change="applyFilters">
                <option value="">Semua asal</option>
                <option value="manual">Ditulis di admin</option>
                <option value="mcp">Draf dari AI (MCP)</option>
            </select>
            <button type="submit" class="btn-secondary">Cari</button>
        </form>

        <div v-if="articles.data.length" class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Judul</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium">Terbit</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="article in articles.data" :key="article.id">
                        <td class="max-w-xs px-4 py-3">
                            <Link :href="article.editUrl" class="font-medium text-slate-900 hover:text-brand-700">{{ article.title }}</Link>
                            <p class="text-xs text-slate-500">
                                Diubah {{ article.updatedAt }}
                                <span v-if="article.sourceClient" class="ml-1 rounded-full bg-violet-100 px-2 py-0.5 font-medium text-violet-800">AI: {{ article.sourceClient }}</span>
                            </p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ article.category ?? '-' }}</td>
                        <td class="px-4 py-3"><StatusBadge :status="article.state" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ article.publishedAt ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a v-if="article.publicUrl" :href="article.publicUrl" target="_blank" rel="noopener" class="mr-3 text-slate-500 hover:text-slate-900">Lihat</a>
                            <Link :href="article.editUrl" class="font-medium text-brand-700 hover:text-brand-900">Ubah</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState
            v-else
            class="mt-6 bg-white"
            :title="filters.q || filters.status || filters.source ? 'Tidak ada artikel yang cocok' : 'Belum ada artikel'"
            :message="filters.q || filters.status || filters.source ? 'Coba ubah kata kunci atau filter status.' : 'Mulai dengan menulis artikel pertama.'"
        />

        <AdminPagination class="mt-6" :paginator="articles" />
    </AdminLayout>
</template>
