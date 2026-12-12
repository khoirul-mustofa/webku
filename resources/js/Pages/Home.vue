<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ArticleCard from '@/Components/ArticleCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductIcon from '@/Components/ProductIcon.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    articles: { type: Array, required: true },
    products: { type: Array, required: true },
});

/** Utamakan produk yang punya screenshot agar visual hero tidak kosong. */
const featuredProduct = computed(() => props.products.find((product) => product.coverUrl) ?? props.products[0] ?? null);
const featuredArticle = computed(() => props.articles[0] ?? null);

const heroHighlights = ['Lisensi resmi', 'Update 1 tahun', 'Pembayaran aman via Xendit'];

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
        <section class="relative overflow-hidden border-b border-slate-200 bg-gradient-to-b from-brand-50 via-white to-white">
            <!-- Motif kepingan logo sebagai latar dekoratif. -->
            <svg aria-hidden="true" viewBox="0 0 200 200" class="pointer-events-none absolute -right-24 -top-24 hidden size-[34rem] text-brand-100/70 lg:block">
                <path fill="currentColor" d="M95 76H38A57 57 0 0 1 95 19Z M95 88V145A57 57 0 0 1 38 88Z M105 88H162A57 57 0 0 1 105 145Z" />
                <path fill="currentColor" class="text-brand-500/20" d="M112 69V12A57 57 0 0 1 169 69Z" />
            </svg>

            <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.1fr_1fr] lg:py-28">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-700 shadow-sm ring-1 ring-brand-100">
                        <span aria-hidden="true" class="size-1.5 rounded-full bg-brand-500" />
                        Belajar &amp; membangun
                    </p>
                    <h1 class="mt-5 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl lg:leading-[1.1]">
                        Tutorial pemrograman yang jelas, dan <span class="text-brand-600">aplikasi siap pakai</span> untuk bisnis Anda.
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
                        {{ $page.props.appName }} menyajikan artikel berbahasa Indonesia seputar Laravel, frontend, dan DevOps, serta aplikasi digital berlisensi yang bisa langsung digunakan.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link href="/produk" class="btn-primary px-5 py-3">Lihat produk</Link>
                        <Link href="/artikel" class="btn-secondary px-5 py-3">Baca artikel</Link>
                    </div>
                    <ul class="mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                        <li v-for="item in heroHighlights" :key="item" class="flex items-center gap-1.5">
                            <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="size-4 text-brand-600">
                                <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" />
                            </svg>
                            {{ item }}
                        </li>
                    </ul>
                </div>

                <!-- Visual hero dari data asli: produk dan artikel terbaru. Dekoratif; konten yang sama ada di bawah. -->
                <div v-if="featuredProduct || featuredArticle" aria-hidden="true" class="relative mx-auto hidden w-full max-w-md lg:block">
                    <div class="absolute -inset-6 rounded-[2.5rem] bg-gradient-to-br from-brand-500/15 via-transparent to-brand-900/10 blur-2xl" />

                    <div v-if="featuredProduct" class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10">
                        <div class="aspect-[16/10] bg-brand-900">
                            <img v-if="featuredProduct.coverUrl" :src="featuredProduct.coverUrl" alt="" class="size-full object-cover object-top" />
                            <div v-else class="grid size-full place-items-center">
                                <ProductIcon :product="featuredProduct" class="size-20 rounded-3xl text-4xl ring-1 ring-white/15" />
                            </div>
                        </div>
                        <div class="flex items-center gap-3 p-4">
                            <ProductIcon :product="featuredProduct" class="size-10 rounded-xl text-base" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900">{{ featuredProduct.name }}</p>
                                <p class="truncate text-sm text-slate-500">{{ featuredProduct.tagline }}</p>
                            </div>
                            <p class="shrink-0 text-right tabular-nums">
                                <span v-if="featuredProduct.formattedRegularPrice" class="block text-xs text-slate-400 line-through">
                                    <span class="sr-only">Harga normal</span>{{ featuredProduct.formattedRegularPrice }}
                                </span>
                                <span class="font-semibold text-slate-900">{{ featuredProduct.formattedPrice }}</span>
                            </p>
                        </div>
                    </div>

                    <div v-if="featuredArticle" class="relative mt-4 ml-auto w-4/5 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-xl shadow-slate-900/10 backdrop-blur" :class="featuredProduct ? '-mr-6' : ''">
                        <p class="flex items-center gap-2 text-xs text-slate-500">
                            <span v-if="featuredArticle.category" class="rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700">{{ featuredArticle.category.name }}</span>
                            Artikel terbaru
                        </p>
                        <p class="mt-2 line-clamp-2 font-semibold leading-snug text-slate-900">{{ featuredArticle.title }}</p>
                    </div>

                    <div class="absolute -left-8 top-6 flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 shadow-lg shadow-slate-900/10">
                        <span class="grid size-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.03 5.91c-.57-.1-1.17.03-1.58.44L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.82c0-.6.24-1.17.66-1.59l6.4-6.4c.41-.41.54-1.01.44-1.58A6 6 0 1 1 21.75 8.25Z" />
                            </svg>
                        </span>
                        <span class="text-xs leading-tight">
                            <span class="block font-semibold text-slate-900">Kunci lisensi terkirim</span>
                            <span class="text-slate-500">otomatis setelah bayar</span>
                        </span>
                    </div>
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
