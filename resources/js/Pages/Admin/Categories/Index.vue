<script setup>
import { Link } from '@inertiajs/vue3';
import AdminPagination from '@/Components/Admin/AdminPagination.vue';
import EmptyState from '@/Components/EmptyState.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({ categories: { type: Object, required: true } });
</script>

<template>
    <AdminLayout title="Kategori">
        <template #actions>
            <Link href="/admin/categories/create" class="btn-primary">Tambah kategori</Link>
        </template>

        <div v-if="categories.data.length" class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 font-medium">Slug</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Artikel</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="category in categories.data" :key="category.id">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ category.name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ category.slug }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ category.articlesCount }}</td>
                        <td class="px-4 py-3 text-right">
                            <Link :href="category.editUrl" class="font-medium text-brand-700 hover:text-brand-900">Ubah</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <EmptyState v-else class="bg-white" title="Belum ada kategori" message="Kategori membantu pembaca menemukan artikel yang sejenis." />

        <AdminPagination class="mt-6" :paginator="categories" />
    </AdminLayout>
</template>
