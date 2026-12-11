<script setup>
import Breadcrumb from '@/Components/Breadcrumb.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ProductCard from '@/Components/ProductCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({ products: { type: Object, required: true } });
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 pt-12 sm:px-6">
            <Breadcrumb :items="[{ label: 'Beranda', href: '/' }, { label: 'Produk' }]" />
            <h1 class="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">Produk &amp; Aplikasi</h1>
            <p class="mt-3 max-w-2xl text-slate-600">Aplikasi digital berlisensi yang siap digunakan untuk bisnis dan pekerjaan Anda.</p>

            <div v-if="products.data.length === 0" class="mt-8">
                <EmptyState title="Belum ada produk" message="Katalog aplikasi sedang disiapkan." />
            </div>
            <template v-else>
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <ProductCard v-for="product in products.data" :key="product.slug" :product="product" />
                </div>
                <div class="mt-10">
                    <Pagination :meta="products.meta" :links="products.links" />
                </div>
            </template>
        </div>
    </PublicLayout>
</template>
