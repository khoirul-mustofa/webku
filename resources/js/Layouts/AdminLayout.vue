<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Alert from '@/Components/Alert.vue';

defineProps({ title: { type: String, required: true } });

const page = usePage();
const user = computed(() => page.props.auth.user);

const nav = computed(() =>
    [
        { label: 'Dashboard', href: '/admin', active: page.url === '/admin' },
        { label: 'Artikel', href: '/admin/articles', active: page.url.startsWith('/admin/articles') },
        { label: 'Kategori', href: '/admin/categories', active: page.url.startsWith('/admin/categories') },
        // Menu produk hanya untuk admin; server tetap menolak editor lewat Policy.
        user.value?.isAdmin ? { label: 'Produk', href: '/admin/products', active: page.url.startsWith('/admin/products') } : null,
    ].filter(Boolean),
);
</script>

<template>
    <div class="min-h-screen bg-slate-50 lg:flex">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow"
        >
            Langsung ke konten
        </a>

        <aside class="border-b border-slate-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-60 lg:flex-col lg:border-r lg:border-b-0">
            <div class="flex h-14 items-center justify-between gap-4 px-4 lg:h-16">
                <Link href="/admin" class="flex items-center gap-2 font-bold tracking-tight">
                    <span aria-hidden="true" class="grid size-7 place-items-center rounded-lg bg-brand-600 text-xs text-white">R</span>
                    Admin
                </Link>
                <Link href="/" class="text-sm text-slate-500 hover:text-slate-900 lg:hidden">Lihat situs</Link>
            </div>

            <nav aria-label="Navigasi admin" class="overflow-x-auto px-2 pb-2 lg:flex-1 lg:pb-0">
                <ul class="flex gap-1 lg:flex-col">
                    <li v-for="item in nav" :key="item.href">
                        <Link
                            :href="item.href"
                            :aria-current="item.active ? 'page' : undefined"
                            class="block whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium"
                            :class="item.active ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                        >
                            {{ item.label }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <div class="hidden border-t border-slate-200 p-4 text-sm lg:block">
                <p class="truncate font-medium text-slate-900">{{ user?.name }}</p>
                <p class="truncate text-slate-500">{{ user?.email }}</p>
                <div class="mt-3 flex flex-col items-start gap-1.5">
                    <Link href="/" class="text-slate-600 hover:text-slate-900">Lihat situs</Link>
                    <Link href="/admin/akun/keamanan" class="text-slate-600 hover:text-slate-900">Keamanan (2FA)</Link>
                    <Link href="/admin/akun/password" class="text-slate-600 hover:text-slate-900">Ganti password</Link>
                    <Link href="/logout" method="post" as="button" class="text-slate-600 hover:text-slate-900">Keluar</Link>
                </div>
            </div>
        </aside>

        <div class="flex-1">
            <main id="konten" class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
                    <slot name="actions" />
                </div>

                <Alert v-if="page.props.flash.success" class="mt-6">{{ page.props.flash.success }}</Alert>

                <div class="mt-6">
                    <slot />
                </div>

                <div class="mt-12 flex gap-4 border-t border-slate-200 pt-4 text-sm lg:hidden">
                    <Link href="/admin/akun/keamanan" class="text-slate-600">Keamanan (2FA)</Link>
                    <Link href="/admin/akun/password" class="text-slate-600">Ganti password</Link>
                    <Link href="/logout" method="post" as="button" class="text-slate-600">Keluar</Link>
                </div>
            </main>
        </div>
    </div>
</template>
