<script setup>
import { Link } from '@inertiajs/vue3';
import ArticleCard from '@/Components/ArticleCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ProductCard from '@/Components/ProductCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    articles: { type: Array, required: true },
    products: { type: Array, required: true },
});
</script>

<template>
    <PublicLayout>
        <section class="border-b border-slate-200 bg-gradient-to-b from-brand-50 to-white">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-700">Belajar &amp; membangun</p>
                <h1 class="mt-3 max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">
                    Tutorial pemrograman yang jelas, dan aplikasi siap pakai untuk bisnis Anda.
                </h1>
                <p class="mt-5 max-w-2xl text-lg leading-relaxed text-slate-600">
                    {{ $page.props.appName }} menyajikan artikel berbahasa Indonesia seputar Laravel, frontend, dan DevOps — serta aplikasi digital berlisensi yang bisa langsung digunakan.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link href="/artikel" class="rounded-lg bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">Baca artikel</Link>
                    <Link href="/produk" class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-900 hover:bg-slate-50">Lihat produk</Link>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6" aria-labelledby="artikel-terbaru">
            <div class="flex items-end justify-between gap-4">
                <h2 id="artikel-terbaru" class="text-2xl font-bold tracking-tight">Artikel terbaru</h2>
                <Link href="/artikel" class="text-sm font-medium text-brand-700 hover:text-brand-900">Semua artikel <span aria-hidden="true">&rarr;</span></Link>
            </div>
            <EmptyState v-if="articles.length === 0" class="mt-6" title="Belum ada artikel" message="Artikel pertama akan segera terbit." />
            <div v-else class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <ArticleCard v-for="article in articles" :key="article.slug" :article="article" />
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 pt-16 sm:px-6" aria-labelledby="produk-unggulan">
            <div class="flex items-end justify-between gap-4">
                <h2 id="produk-unggulan" class="text-2xl font-bold tracking-tight">Aplikasi digital</h2>
                <Link href="/produk" class="text-sm font-medium text-brand-700 hover:text-brand-900">Semua produk <span aria-hidden="true">&rarr;</span></Link>
            </div>
            <EmptyState v-if="products.length === 0" class="mt-6" title="Belum ada produk" message="Katalog aplikasi sedang disiapkan." />
            <div v-else class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <ProductCard v-for="product in products" :key="product.slug" :product="product" />
            </div>
        </section>
    </PublicLayout>
</template>
