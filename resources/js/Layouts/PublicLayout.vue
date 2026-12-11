<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const appName = computed(() => page.props.appName);

const nav = computed(() => [
    { label: 'Artikel', href: '/artikel', active: page.url.startsWith('/artikel') || page.url.startsWith('/kategori') },
    { label: 'Produk', href: '/produk', active: page.url.startsWith('/produk') },
]);

const footerNav = [
    {
        title: 'Jelajahi',
        links: [
            { label: 'Artikel', href: '/artikel' },
            { label: 'Produk', href: '/produk' },
        ],
    },
    {
        title: 'Bantuan',
        links: [
            { label: 'Kontak', href: '/kontak' },
            { label: 'Kebijakan Refund', href: '/kebijakan-refund' },
        ],
    },
    {
        title: 'Legal',
        links: [
            { label: 'Syarat & Ketentuan', href: '/syarat-ketentuan' },
            { label: 'Kebijakan Privasi', href: '/kebijakan-privasi' },
        ],
    },
];
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow"
        >
            Langsung ke konten
        </a>

        <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/75">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/" class="flex items-center gap-2 text-lg font-bold tracking-tight">
                    <span aria-hidden="true" class="grid size-8 place-items-center rounded-lg bg-brand-600 text-sm text-white">R</span>
                    {{ appName }}
                </Link>
                <nav aria-label="Navigasi utama">
                    <ul class="flex items-center gap-1 sm:gap-2">
                        <li v-for="item in nav" :key="item.href">
                            <Link
                                :href="item.href"
                                :aria-current="item.active ? 'page' : undefined"
                                class="rounded-md px-3 py-2 text-sm font-medium transition-colors"
                                :class="item.active ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                        <li v-if="page.props.auth.user?.isStaff">
                            <Link href="/admin" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Admin</Link>
                        </li>
                        <li v-else-if="page.props.auth.user">
                            <Link
                                href="/akun"
                                :aria-current="page.url.startsWith('/akun') ? 'page' : undefined"
                                class="rounded-md px-3 py-2 text-sm font-medium transition-colors"
                                :class="page.url.startsWith('/akun') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                            >
                                Akun
                            </Link>
                        </li>
                        <li v-else>
                            <Link href="/login" class="ml-1 rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:border-slate-400 hover:bg-slate-50">Masuk</Link>
                        </li>
                    </ul>
                </nav>
            </div>
        </header>

        <main id="konten" class="flex-1">
            <slot />
        </main>

        <footer class="mt-20 border-t border-slate-200 bg-slate-50 text-sm">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <Link href="/" class="flex items-center gap-2 text-base font-bold tracking-tight text-slate-900">
                        <span aria-hidden="true" class="grid size-7 place-items-center rounded-lg bg-brand-600 text-xs text-white">R</span>
                        {{ appName }}
                    </Link>
                    <p class="mt-3 max-w-xs leading-relaxed text-slate-600">
                        Tutorial pemrograman berbahasa Indonesia dan aplikasi digital berlisensi untuk bisnis Anda.
                    </p>
                </div>
                <nav v-for="group in footerNav" :key="group.title" :aria-label="group.title">
                    <h2 class="font-semibold text-slate-900">{{ group.title }}</h2>
                    <ul class="mt-3 space-y-2">
                        <li v-for="link in group.links" :key="link.href">
                            <Link :href="link.href" class="text-slate-600 hover:text-slate-900">{{ link.label }}</Link>
                        </li>
                    </ul>
                </nav>
            </div>
            <div class="border-t border-slate-200">
                <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>&copy; {{ page.props.currentYear }} {{ appName }}. Hak cipta dilindungi.</p>
                    <a href="/sitemap.xml" class="hover:text-slate-900">Sitemap</a>
                </div>
            </div>
        </footer>
    </div>
</template>
