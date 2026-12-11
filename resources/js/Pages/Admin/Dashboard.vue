<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
    greeting: { type: String, required: true },
    today: { type: String, required: true },
    stats: { type: Object, required: true },
    recentArticles: { type: Array, required: true },
    upcomingArticles: { type: Array, required: true },
    topCategories: { type: Array, required: true },
    twoFactorEnabled: { type: Boolean, required: true },
});

const page = usePage();
const firstName = computed(() => (page.props.auth.user?.name ?? '').split(/\s+/)[0]);
const numberFormat = new Intl.NumberFormat('id-ID');

const cards = computed(() =>
    [
        {
            label: 'Artikel terbit',
            value: props.stats.publishedArticles,
            note: `+${numberFormat.format(props.stats.publishedLast30Days)} dalam 30 hari terakhir`,
            icon: 'document',
            tone: 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
            href: '/admin/articles?status=published',
        },
        {
            label: 'Draft',
            value: props.stats.draftArticles,
            note: props.stats.draftArticles ? 'Menunggu diselesaikan' : 'Tidak ada draft tertunda',
            icon: 'pencil',
            tone: 'bg-slate-100 text-slate-700 ring-slate-600/15',
            href: '/admin/articles?status=draft',
        },
        {
            label: 'Terjadwal',
            value: props.stats.scheduledArticles,
            note: props.upcomingArticles[0] ? `Berikutnya ${props.upcomingArticles[0].publishesIn}` : 'Belum ada jadwal terbit',
            icon: 'calendar',
            tone: 'bg-amber-50 text-amber-700 ring-amber-600/15',
            href: '/admin/articles?status=scheduled',
        },
        {
            label: 'Kategori',
            value: props.stats.categories,
            note: 'Pengelompokan artikel',
            icon: 'tag',
            tone: 'bg-sky-50 text-sky-700 ring-sky-600/15',
            href: '/admin/categories',
        },
        props.stats.activeProducts !== null
            ? {
                  label: 'Produk aktif',
                  value: props.stats.activeProducts,
                  note: `${numberFormat.format(props.stats.draftProducts)} produk masih draft`,
                  icon: 'cube',
                  tone: 'bg-brand-50 text-brand-700 ring-brand-600/15',
                  href: '/admin/products?status=active',
              }
            : null,
    ].filter(Boolean),
);

const maxCategoryArticles = computed(() => Math.max(1, ...props.topCategories.map((category) => category.articles)));
</script>

<template>
    <AdminLayout title="Dashboard">
        <template #heading>
            <p class="text-sm font-medium text-slate-500">{{ today }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ greeting }}, {{ firstName }}</h1>
        </template>

        <template #actions>
            <Link href="/admin/categories/create" class="btn-secondary">
                <Icon name="plus" class="size-4" />
                Kategori
            </Link>
            <Link href="/admin/articles/create" class="btn-primary">
                <Icon name="pencil" class="size-4" />
                Tulis artikel
            </Link>
        </template>

        <div class="space-y-6">
            <!-- Saran keamanan: admin sudah dipaksa lewat middleware, jadi ini untuk editor. -->
            <div
                v-if="!twoFactorEnabled"
                class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center"
            >
                <Icon name="shield" class="size-6 shrink-0 text-amber-700" />
                <p class="flex-1 text-sm text-amber-900">
                    <span class="font-semibold">Lindungi akun Anda.</span>
                    Aktifkan autentikasi dua faktor agar akun tetap aman walau password bocor.
                </p>
                <Link href="/admin/akun/keamanan" class="btn-secondary shrink-0">Aktifkan 2FA</Link>
            </div>

            <!-- Angka utama -->
            <ul class="grid grid-cols-2 gap-3 sm:gap-4" :class="cards.length === 5 ? 'lg:grid-cols-3 xl:grid-cols-5' : 'xl:grid-cols-4'">
                <li v-for="card in cards" :key="card.label">
                    <Link
                        :href="card.href"
                        class="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5 transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md motion-reduce:transform-none"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium text-slate-600">{{ card.label }}</p>
                            <span class="hidden size-9 shrink-0 place-items-center rounded-xl ring-1 ring-inset sm:grid" :class="card.tone">
                                <Icon :name="card.icon" class="size-5" />
                            </span>
                        </div>
                        <p class="mt-2 text-2xl font-semibold sm:mt-3 sm:text-3xl tracking-tight text-slate-900 tabular-nums">{{ numberFormat.format(card.value) }}</p>
                        <p class="mt-auto pt-2 text-xs text-slate-500">{{ card.note }}</p>
                    </Link>
                </li>
            </ul>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Artikel terakhir diubah -->
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs lg:col-span-2" aria-labelledby="judul-terbaru">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 id="judul-terbaru" class="font-semibold text-slate-900">Terakhir diubah</h2>
                            <p class="text-sm text-slate-500">Lanjutkan pekerjaan dari artikel terbaru.</p>
                        </div>
                        <Link href="/admin/articles" class="inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-900">
                            Semua
                            <Icon name="chevronRight" class="size-4" />
                        </Link>
                    </div>

                    <ul v-if="recentArticles.length" class="divide-y divide-slate-100">
                        <li v-for="article in recentArticles" :key="article.id">
                            <Link :href="article.editUrl" class="flex items-center gap-4 px-5 py-3.5 hover:bg-slate-50">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-500">
                                    <Icon name="document" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-slate-900">{{ article.title }}</span>
                                    <span class="block truncate text-xs text-slate-500">
                                        {{ [article.category ?? 'Tanpa kategori', article.author, `diubah ${article.updatedAgo}`].filter(Boolean).join(' · ') }}
                                    </span>
                                </span>
                                <StatusBadge :status="article.state" class="shrink-0" />
                            </Link>
                        </li>
                    </ul>
                    <div v-else class="px-5 py-12 text-center">
                        <Icon name="document" class="mx-auto size-10 text-slate-300" />
                        <p class="mt-3 font-medium text-slate-900">Belum ada artikel</p>
                        <p class="mt-1 text-sm text-slate-500">Mulai dengan menulis artikel pertama Anda.</p>
                        <Link href="/admin/articles/create" class="btn-primary mt-4">Tulis artikel</Link>
                    </div>
                </section>

                <div class="space-y-6">
                    <!-- Jadwal terbit -->
                    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs" aria-labelledby="judul-jadwal">
                        <div class="border-b border-slate-100 px-5 py-4">
                            <h2 id="judul-jadwal" class="font-semibold text-slate-900">Jadwal terbit</h2>
                        </div>
                        <ol v-if="upcomingArticles.length" class="space-y-1 p-2">
                            <li v-for="article in upcomingArticles" :key="article.id">
                                <Link :href="article.editUrl" class="flex gap-3 rounded-lg px-3 py-2.5 hover:bg-slate-50">
                                    <Icon name="clock" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-slate-900">{{ article.title }}</span>
                                        <span class="block text-xs text-slate-500">{{ article.publishedAt }} · {{ article.publishesIn }}</span>
                                    </span>
                                </Link>
                            </li>
                        </ol>
                        <p v-else class="px-5 py-8 text-center text-sm text-slate-500">
                            Tidak ada artikel terjadwal. Atur tanggal terbit di masa depan untuk menjadwalkan.
                        </p>
                    </section>

                    <!-- Kategori teratas -->
                    <section class="rounded-2xl border border-slate-200 bg-white shadow-xs" aria-labelledby="judul-kategori">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h2 id="judul-kategori" class="font-semibold text-slate-900">Kategori teratas</h2>
                            <span class="text-xs text-slate-500">artikel terbit</span>
                        </div>
                        <ul v-if="topCategories.length" class="space-y-3 px-5 py-4">
                            <li v-for="category in topCategories" :key="category.id">
                                <Link :href="category.editUrl" class="group block">
                                    <span class="flex items-center justify-between gap-3 text-sm">
                                        <span class="truncate font-medium text-slate-700 group-hover:text-slate-900">{{ category.name }}</span>
                                        <span class="tabular-nums text-slate-500">{{ numberFormat.format(category.articles) }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                        <span
                                            class="block h-full rounded-full bg-brand-600"
                                            :style="{ width: `${Math.max(4, (category.articles / maxCategoryArticles) * 100)}%` }"
                                        />
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="px-5 py-8 text-center text-sm text-slate-500">Belum ada kategori.</p>
                    </section>
                </div>
            </div>

            <p class="hidden items-center gap-2 text-sm text-slate-500 sm:flex">
                <Icon name="search" class="size-4" />
                Tip: tekan <kbd class="rounded border border-slate-300 bg-white px-1.5 text-xs font-medium text-slate-700">Ctrl K</kbd> untuk lompat ke halaman atau mencari artikel.
            </p>
        </div>
    </AdminLayout>
</template>
