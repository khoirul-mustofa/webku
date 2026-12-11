<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({ stats: { type: Object, required: true } });

const cards = computed(() =>
    [
        { label: 'Artikel terbit', value: props.stats.publishedArticles, href: '/admin/articles?status=published' },
        { label: 'Artikel draft', value: props.stats.draftArticles, href: '/admin/articles?status=draft' },
        { label: 'Kategori', value: props.stats.categories, href: '/admin/categories' },
        props.stats.activeProducts !== null ? { label: 'Produk aktif', value: props.stats.activeProducts, href: '/admin/products?status=active' } : null,
    ].filter(Boolean),
);
</script>

<template>
    <AdminLayout title="Dashboard">
        <template #actions>
            <Link href="/admin/articles/create" class="btn-primary">Tulis artikel</Link>
        </template>

        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <li v-for="card in cards" :key="card.label">
                <Link :href="card.href" class="block rounded-xl border border-slate-200 bg-white p-5 hover:border-brand-600">
                    <p class="text-sm text-slate-500">{{ card.label }}</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums">{{ card.value }}</p>
                </Link>
            </li>
        </ul>
    </AdminLayout>
</template>
