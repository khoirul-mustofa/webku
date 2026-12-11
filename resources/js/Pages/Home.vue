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

/** Klaim di sini harus sesuai perilaku sistem dan Kebijakan Refund. */
const trustPoints = [
    {
        title: 'Kunci lisensi langsung terkirim',
        text: 'Begitu pembayaran terverifikasi, kunci lisensi muncul di halaman Akun dan dikirim ke email Anda.',
        icon: 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.57-.1-1.17.03-1.58.44L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.4-6.4c.41-.41.54-1.01.44-1.58A6 6 0 1 1 21.75 8.25Z',
    },
    {
        title: 'Sekali bayar',
        text: 'Lisensi berlaku selamanya untuk versi yang dibeli, termasuk gratis update selama 1 tahun.',
        icon: 'M16.02 9.35h4.99v-.001M2.99 19.64v-4.99m0 0h4.99m-4.99 0 3.18 3.18a8.25 8.25 0 0 0 13.8-3.7M4.03 9.87a8.25 8.25 0 0 1 13.8-3.7l3.18 3.18m0-4.99v4.99',
    },
    {
        title: 'Pembayaran lewat Xendit',
        text: 'Transfer bank (VA), QRIS, e-wallet, atau kartu. Data kartu dan rekening tidak pernah melewati server kami.',
        icon: 'M9 12.75 11.25 15 15 9.75m-3-7.04A11.96 11.96 0 0 1 3.6 6 12 12 0 0 0 3 9.75c0 5.59 3.82 10.29 9 11.62 5.18-1.33 9-6.03 9-11.62 0-1.31-.21-2.57-.6-3.75h-.15c-3.2 0-6.1-1.25-8.25-3.29Z',
    },
    {
        title: 'Refund yang jelas',
        text: 'Ada kendala yang tidak bisa kami perbaiki? Ajukan refund dalam 7 hari.',
        link: { label: 'Kebijakan Refund', href: '/kebijakan-refund' },
        icon: 'M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3',
    },
];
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
                    {{ $page.props.appName }} menyajikan artikel berbahasa Indonesia seputar Laravel, frontend, dan DevOps, serta aplikasi digital berlisensi yang bisa langsung digunakan.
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

        <section class="mx-auto max-w-6xl px-4 pt-20 sm:px-6" aria-labelledby="kenapa-kami">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-6 py-10 sm:px-10">
                <h2 id="kenapa-kami" class="text-2xl font-bold tracking-tight">Beli aplikasi dengan tenang</h2>
                <p class="mt-2 max-w-2xl text-slate-600">Proses pembelian yang jelas dari pembayaran sampai kunci lisensi ada di tangan Anda.</p>
                <ul class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="point in trustPoints" :key="point.title">
                        <span aria-hidden="true" class="grid size-10 place-items-center rounded-lg bg-white text-brand-700 ring-1 ring-slate-200">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="point.icon" />
                            </svg>
                        </span>
                        <h3 class="mt-4 font-semibold text-slate-900">{{ point.title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                            {{ point.text }}
                            <Link v-if="point.link" :href="point.link.href" class="font-medium text-brand-700 hover:text-brand-900">{{ point.link.label }}</Link>
                        </p>
                    </li>
                </ul>
            </div>
        </section>
    </PublicLayout>
</template>
